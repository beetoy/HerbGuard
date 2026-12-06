import { readdir, readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createInterface } from 'node:readline/promises';
import process from 'node:process';
import { CopilotClient, RuntimeConnection } from '@microsoft/copilot-sdk';

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const projectInstructionsPath = path.join(projectRoot, 'AGENTS.md');
const agentDirectory = path.join(projectRoot, 'agents');
const skillDirectory = path.join(agentDirectory, 'skills');
const skillAssignments = {
    herbguard: [
        'blade-ui',
        'demo-admin-seeding',
        'intake-reminders',
        'plant-dataset-import',
        'plant-scanner',
    ],
};

function printUsage() {
    console.log(`Usage:
  node scripts/use-agents.mjs [--agent herbguard] "<task>"
  npm run agents -- [--agent herbguard] "<task>"

This optional CLI runner starts its own authenticated Copilot SDK session.
`);
}

function printChatInstructions() {
    console.log(`To use the HerbGuard agent in Copilot Chat:
  1. Open Copilot Chat in VS Code.
  2. Select Agent mode.
  3. Select HerbGuard from the agent picker and enter your request in chat.

The CLI runner is optional and requires a task prompt plus an authenticated Copilot SDK runtime.
`);
}

function parseArguments(args) {
    let agentAlias = 'herbguard';
    const taskParts = [];

    for (let index = 0; index < args.length; index += 1) {
        const argument = args[index];

        if (argument === '--help' || argument === '-h') {
            return { help: true };
        }

        if (argument === '--agent') {
            agentAlias = args[index + 1];
            if (!agentAlias) {
                throw new Error('Provide an agent name after --agent.');
            }
            index += 1;
            continue;
        }

        if (argument.startsWith('--')) {
            throw new Error(`Unknown option: ${argument}`);
        }

        taskParts.push(argument);
    }

    const task = taskParts.join(' ').trim();
    if (agentAlias && agentAlias !== 'herbguard') {
        throw new Error(`Unknown agent "${agentAlias}". Choose herbguard.`);
    }

    if (!task) {
        return { chatHelp: true };
    }

    return { agentAlias, task };
}

function readFrontmatter(markdown, filePath) {
    const match = markdown.match(/^---\r?\n([\s\S]*?)\r?\n---\r?\n?([\s\S]*)$/);
    if (!match) {
        throw new Error(`Agent file has invalid frontmatter: ${filePath}`);
    }

    const name = match[1].match(/^name:\s*(.+)$/m)?.[1]?.trim();
    const description = match[1].match(/^description:\s*(.+)$/m)?.[1]?.trim();
    const toolsMatch = match[1].match(/^tools:\s*\[([^\]]*)\]\s*$/m);

    if (!name || !description || !toolsMatch) {
        throw new Error(`Agent file needs name, description, and a tools allowlist: ${filePath}`);
    }

    const tools = toolsMatch[1]
        .split(',')
        .map((tool) => tool.trim().replace(/^['"]|['"]$/g, ''))
        .filter(Boolean);
    if (tools.length === 0) {
        throw new Error(`Agent file needs at least one allowed tool: ${filePath}`);
    }

    return {
        name: name.replace(/^["']|["']$/g, ''),
        description: description.replace(/^["']|["']$/g, ''),
        prompt: match[2].trim(),
        tools,
    };
}

async function loadAgents() {
    const projectInstructions = (await readFile(projectInstructionsPath, 'utf8')).trim();
    if (!projectInstructions) {
        throw new Error(`Project instructions are empty: ${projectInstructionsPath}`);
    }

    const files = (await readdir(agentDirectory))
        .filter((file) => file.endsWith('.agent.md'))
        .sort();

    if (files.length === 0) {
        throw new Error(`No custom agents found in ${agentDirectory}`);
    }

    return Promise.all(files.map(async (file) => {
        const alias = file.replace(/^herbguard-/, '').replace(/\.agent\.md$/, '');
        const content = await readFile(path.join(agentDirectory, file), 'utf8');
        const agent = readFrontmatter(content, file);

        return {
            ...agent,
            prompt: `${projectInstructions}\n\n${agent.prompt}`,
            ...(skillAssignments[alias] ? { skills: skillAssignments[alias] } : {}),
            alias,
        };
    }));
}

function permissionDescription(request) {
    const details = [`Permission requested: ${request.kind ?? 'unknown'}`];

    if (request.command) {
        details.push(`Command: ${request.command}`);
    }
    if (request.commands) {
        details.push(`Commands: ${JSON.stringify(request.commands)}`);
    }
    if (request.fileName) {
        details.push(`File: ${request.fileName}`);
    }
    if (request.diff) {
        details.push(`Proposed diff:\n${request.diff}`);
    }
    if (request.url) {
        details.push(`URL: ${request.url}`);
    }
    if (request.toolName) {
        details.push(`Tool: ${request.toolName}`);
    }

    return details.join('\n');
}

async function run() {
    const options = parseArguments(process.argv.slice(2));
    if (options.help) {
        printUsage();
        return;
    }
    if (options.chatHelp) {
        printChatInstructions();
        return;
    }

    const agents = await loadAgents();
    const selectedAgent = agents.find((agent) => agent.alias === options.agentAlias);
    if (!process.stdin.isTTY) {
        throw new Error('Run this command from an interactive terminal so you can approve or decline tool actions.');
    }

    const readline = createInterface({ input: process.stdin, output: process.stdout });
    let permissionQueue = Promise.resolve();

    const client = new CopilotClient({
        mode: 'coding-agent',
        runtime: RuntimeConnection.forSpawnedStdio({
            workingDirectory: projectRoot,
        }),
    });
    let session;
    let clientStarted = false;

    try {
        await client.start();
        clientStarted = true;
        session = await client.createSession({
            workingDirectory: projectRoot,
            model: process.env.COPILOT_MODEL || 'auto',
            ...(!selectedAgent ? {
                systemMessage: {
                    mode: 'append',
                    content: await readFile(projectInstructionsPath, 'utf8'),
                },
            } : {}),
            agents: {
                definitions: agents.map(({ alias, ...agent }) => agent),
                ...(selectedAgent ? { selected: selectedAgent.name } : {}),
            },
            skills: {
                directories: [skillDirectory],
                enabled: true,
            },
            permissions: {
                onRequest: (request) => {
                    const approval = permissionQueue.then(async () => {
                        console.log(`\n${permissionDescription(request)}`);
                        const answer = await readline.question('Approve this operation once? [y/N] ');

                        return answer.trim().toLowerCase() === 'y'
                            ? { kind: 'approve-once' }
                            : { kind: 'reject', feedback: 'Declined by the user.' };
                    });
                    permissionQueue = approval.catch(() => {});

                    return approval;
                },
            },
        });

        const agentNote = selectedAgent
            ? `Use the ${selectedAgent.name} project agent to implement this task.`
            : 'Use the HerbGuard project agent and relevant skills to implement this task.';

        const result = await session.sendAndWait({
            prompt: `${agentNote}\n\nTask: ${options.task}`,
        });

        if (!result?.data?.content) {
            throw new Error('Copilot finished without a text response.');
        }

        console.log(result.data.content);
    } finally {
        readline.close();
        try {
            if (session) {
                await session.disconnect();
            }
        } finally {
            if (clientStarted) {
                await client.stop();
            }
        }
    }
}

run().catch((error) => {
    console.error(error instanceof Error ? error.message : String(error));
    process.exitCode = 1;
});
