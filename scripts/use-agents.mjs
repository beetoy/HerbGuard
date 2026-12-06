import { readdir, readFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createInterface } from 'node:readline/promises';
import process from 'node:process';
import { CopilotClient, RuntimeConnection } from '@microsoft/copilot-sdk';

const projectRoot = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const projectInstructionsPath = path.join(projectRoot, 'AGENTS.md');
const agentDirectory = path.join(projectRoot, '.github', 'agents');
const skillDirectory = path.join(projectRoot, '.github', 'skills');
const skillAssignments = {
    backend: ['demo-admin-seeding', 'intake-reminders'],
    'plant-data': ['plant-dataset-import'],
    scanner: ['plant-scanner'],
    ui: ['blade-ui'],
};

function printUsage() {
    console.log(`Usage:
  node scripts/use-agents.mjs [--agent <backend|plant-data|scanner|ui>] "<task>"
  npm run agents -- [--agent <backend|plant-data|scanner|ui>] "<task>"

Without --agent, Copilot can delegate to any available HerbGuard agent.
`);
}

function parseArguments(args) {
    let agentAlias;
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
    if (!task) {
        throw new Error('Provide a task for Copilot.');
    }

    if (agentAlias && !['backend', 'plant-data', 'scanner', 'ui'].includes(agentAlias)) {
        throw new Error(`Unknown agent "${agentAlias}". Choose backend, plant-data, scanner, or ui.`);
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

    if (!name || !description) {
        throw new Error(`Agent file needs name and description frontmatter: ${filePath}`);
    }

    return {
        name: name.replace(/^["']|["']$/g, ''),
        description: description.replace(/^["']|["']$/g, ''),
        prompt: match[2].trim(),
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
            ? `Use the ${selectedAgent.name} specialist for this task.`
            : 'Use relevant HerbGuard specialist agents and skills when helpful. Delegate only independent work; handle a single continuous trace directly.';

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
