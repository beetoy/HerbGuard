@extends('layouts.herbguard')

@section('title', $mode === 'create' ? 'Add Plant' : 'Edit Plant')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/Admin.css') }}">
@endpush

@section('content')
    @include('components.sidebar')
    @include('components.admin-toasts')

    <main class="admin-main">
        <div class="admin-container">
            <header class="admin-header">
                <div>
                    <p class="admin-kicker">Dataset Admin</p>
                    <h1>{{ $mode === 'create' ? 'Add Plant' : 'Edit Plant' }}</h1>
                    <p>{{ $mode === 'create' ? 'Create a new dataset record.' : 'Update this plant and its medicinal uses.' }}</p>
                </div>
                <a href="{{ route('admin.plants.index') }}" class="admin-button">Back to dataset</a>
            </header>

            <form method="POST" action="{{ $mode === 'create' ? route('admin.plants.store') : route('admin.plants.update', $plant) }}" class="admin-form">
                @csrf
                @if($mode === 'edit')
                    @method('PUT')
                @endif

                <section class="admin-panel">
                    <div class="admin-panel-heading">
                        <h2>Plant Details</h2>
                    </div>

                    <div class="admin-grid">
                        <label>
                            Common name
                            <input name="common_name" value="{{ old('common_name', $plant->common_name) }}">
                            @error('common_name')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Scientific name
                            <input name="scientific_name" value="{{ old('scientific_name', $plant->scientific_name) }}" required>
                            @error('scientific_name')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Family
                            <input name="family" value="{{ old('family', $plant->family) }}">
                            @error('family')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Local name
                            <input name="local_name" value="{{ old('local_name', $plant->local_name) }}">
                            @error('local_name')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Habit
                            <input name="habit" value="{{ old('habit', $plant->habit) }}">
                            @error('habit')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Suggested duration
                            <input type="number" min="1" max="365" name="suggested_duration" value="{{ old('suggested_duration', $plant->suggested_duration) }}">
                            @error('suggested_duration')<span>{{ $message }}</span>@enderror
                        </label>
                    </div>

                    <div class="admin-grid admin-grid-wide">
                        <label>
                            Regions
                            <textarea name="regions" rows="3">{{ old('regions', $plant->regions) }}</textarea>
                            @error('regions')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Provinces
                            <textarea name="provinces" rows="3">{{ old('provinces', $plant->provinces) }}</textarea>
                            @error('provinces')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Suggested frequency
                            <input name="suggested_frequency" value="{{ old('suggested_frequency', $plant->suggested_frequency) }}">
                            @error('suggested_frequency')<span>{{ $message }}</span>@enderror
                        </label>
                        <label>
                            Usage notes
                            <textarea name="usage_notes" rows="3">{{ old('usage_notes', $plant->usage_notes) }}</textarea>
                            @error('usage_notes')<span>{{ $message }}</span>@enderror
                        </label>
                    </div>
                </section>

                <section class="admin-panel">
                    <div class="admin-panel-heading">
                        <h2>Medicinal Uses</h2>
                        <button type="button" class="admin-button admin-button-small" id="add-use">Add use</button>
                    </div>

                    <div id="uses-list" class="admin-uses-list">
                        @php
                            $oldUses = old('uses');
                            $formUses = $oldUses !== null ? collect($oldUses) : $uses;
                        @endphp
                        @foreach($formUses as $index => $use)
                            @php
                                $useId = is_array($use) ? ($use['id'] ?? null) : $use->id;
                                $medicinalUse = is_array($use) ? ($use['medicinal_use'] ?? '') : $use->medicinal_use;
                                $partUsed = is_array($use) ? ($use['part_used'] ?? '') : $use->part_used;
                                $preparation = is_array($use) ? ($use['preparation'] ?? '') : $use->preparation;
                                $direction = is_array($use) ? ($use['direction'] ?? '') : $use->direction;
                                $markedForRemoval = is_array($use) && !empty($use['_delete']);
                                $deleteToken = is_array($use) ? ($use['_delete_token'] ?? '') : '';
                            @endphp
                            <div class="admin-use-item{{ $markedForRemoval ? ' admin-use-item-removing' : '' }}">
                                <input type="hidden" name="uses[{{ $index }}][id]" value="{{ $useId }}">
                                <input type="hidden" class="admin-delete-flag" name="uses[{{ $index }}][_delete]" value="{{ $markedForRemoval ? '1' : '0' }}">
                                <input type="hidden" class="admin-delete-token" name="uses[{{ $index }}][_delete_token]" value="{{ $deleteToken }}">
                                <div class="admin-use-fields" @if($markedForRemoval) hidden @endif>
                                <div class="admin-grid admin-grid-wide">
                                    <label>
                                        Medicinal use
                                        <textarea name="uses[{{ $index }}][medicinal_use]" rows="2">{{ $medicinalUse }}</textarea>
                                    </label>
                                    <label>
                                        Part used
                                        <textarea name="uses[{{ $index }}][part_used]" rows="2">{{ $partUsed }}</textarea>
                                    </label>
                                    <label>
                                        Preparation
                                        <textarea name="uses[{{ $index }}][preparation]" rows="3">{{ $preparation }}</textarea>
                                    </label>
                                    <label>
                                        Direction
                                        <textarea name="uses[{{ $index }}][direction]" rows="3">{{ $direction }}</textarea>
                                    </label>
                                </div>
                                <button type="button" class="admin-button admin-button-danger admin-button-small admin-remove-use">Remove this use</button>
                                </div>
                                <div class="admin-removal-state" @if(!$markedForRemoval) hidden @endif>
                                    <div class="admin-removal-copy">
                                        <strong>Removal pending</strong>
                                        <span>This use is not deleted yet. It will only be removed after you save changes.</span>
                                    </div>
                                    <button type="button" class="admin-button admin-button-small admin-undo-remove">Undo removal</button>
                                </div>
                                @error("uses.{$index}._delete")<span class="admin-field-error">{{ $message }}</span>@enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                <div class="admin-form-actions">
                    <button type="submit" class="admin-button admin-button-primary">{{ $mode === 'create' ? 'Create plant' : 'Save changes' }}</button>
                </div>
            </form>
        </div>
    </main>

    <div class="admin-modal" id="remove-use-modal" hidden>
        <div class="admin-modal-backdrop" data-close-modal></div>
        <section class="admin-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="remove-use-title">
            <h2 id="remove-use-title">Remove medicinal use?</h2>
            <p>This action will take effect when you save the plant. Enter your admin password to confirm.</p>
            <label for="remove-use-password">Admin password</label>
            <input type="password" id="remove-use-password" autocomplete="current-password">
            <p class="admin-modal-error" id="remove-use-error" role="alert" hidden></p>
            <div class="admin-modal-actions">
                <button type="button" class="admin-button" data-close-modal>Cancel</button>
                <button type="button" class="admin-button admin-button-danger" id="confirm-remove-use">Confirm removal</button>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('DOMContentLoaded', function () {
            const list = document.getElementById('uses-list');
            const addButton = document.getElementById('add-use');
            const modal = document.getElementById('remove-use-modal');
            const passwordInput = document.getElementById('remove-use-password');
            const modalError = document.getElementById('remove-use-error');
            const confirmButton = document.getElementById('confirm-remove-use');
            const confirmUrl = @json(route('admin.confirm-use-removal'));
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            let selectedItem = null;
            let index = list.querySelectorAll('.admin-use-item').length;

            function closeModal() {
                modal.hidden = true;
                passwordInput.value = '';
                modalError.hidden = true;
                selectedItem = null;
            }

            function markForRemoval(item, token) {
                item.querySelector('.admin-delete-flag').value = '1';
                item.querySelector('.admin-delete-token').value = token;
                item.querySelector('.admin-use-fields').hidden = true;
                item.querySelector('.admin-removal-state').hidden = false;
                item.classList.add('admin-use-item-removing');
            }

            list.addEventListener('click', function (event) {
                const removeButton = event.target.closest('.admin-remove-use');
                const undoButton = event.target.closest('.admin-undo-remove');

                if (removeButton) {
                    const item = removeButton.closest('.admin-use-item');
                    const useId = item.querySelector('input[name$="[id]"]')?.value;

                    if (!useId) {
                        item.remove();
                        window.adminToast('Unsaved medicinal-use form discarded.', 'info');
                        return;
                    }

                    selectedItem = item;
                    modal.hidden = false;
                    passwordInput.focus();
                }

                if (undoButton) {
                    const item = undoButton.closest('.admin-use-item');
                    item.querySelector('.admin-delete-flag').value = '0';
                    item.querySelector('.admin-delete-token').value = '';
                    item.querySelector('.admin-use-fields').hidden = false;
                    item.querySelector('.admin-removal-state').hidden = true;
                    item.classList.remove('admin-use-item-removing');
                    item.querySelector('.admin-field-error')?.remove();
                    const removeButton = item.querySelector('.admin-remove-use');
                    removeButton.focus();
                    window.adminToast('Removal undone. This medicinal use will be kept.', 'success');
                }
            });

            modal.querySelectorAll('[data-close-modal]').forEach(button => {
                button.addEventListener('click', closeModal);
            });

            confirmButton.addEventListener('click', async function () {
                if (!selectedItem || !passwordInput.value) {
                    modalError.textContent = 'Enter your admin password.';
                    modalError.hidden = false;
                    return;
                }

                confirmButton.disabled = true;
                modalError.hidden = true;

                try {
                    const useId = selectedItem.querySelector('input[name$="[id]"]')?.value || null;
                    const response = await fetch(confirmUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ password: passwordInput.value, use_id: useId }),
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        throw new Error(data.errors?.password?.[0] || data.message || 'Password confirmation failed.');
                    }

                    if (useId) {
                        markForRemoval(selectedItem, data.token);
                        closeModal();
                        window.adminToast('Medicinal use marked for removal. Save changes to apply it.', 'warning');
                    } else {
                        selectedItem.remove();
                        closeModal();
                        window.adminToast('Unsaved medicinal-use form discarded.', 'info');
                    }
                } catch (error) {
                    modalError.textContent = error.message;
                    modalError.hidden = false;
                    window.adminToast(error.message, 'error');
                } finally {
                    confirmButton.disabled = false;
                }
            });

            passwordInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    confirmButton.click();
                }
            });

            addButton.addEventListener('click', function () {
                const item = document.createElement('div');
                item.className = 'admin-use-item';
                item.innerHTML = `
                    <input type="hidden" name="uses[${index}][id]" value="">
                    <input type="hidden" name="uses[${index}][_delete]" class="admin-delete-flag" value="0">
                    <input type="hidden" name="uses[${index}][_delete_token]" class="admin-delete-token" value="">
                    <div class="admin-use-fields">
                    <div class="admin-grid admin-grid-wide">
                        <label>Medicinal use<textarea name="uses[${index}][medicinal_use]" rows="2"></textarea></label>
                        <label>Part used<textarea name="uses[${index}][part_used]" rows="2"></textarea></label>
                        <label>Preparation<textarea name="uses[${index}][preparation]" rows="3"></textarea></label>
                        <label>Direction<textarea name="uses[${index}][direction]" rows="3"></textarea></label>
                    </div>
                    <button type="button" class="admin-button admin-button-danger admin-button-small admin-remove-use">Remove this use</button>
                    </div>
                    <div class="admin-removal-state" hidden>
                        <div class="admin-removal-copy">
                            <strong>Removal pending</strong>
                            <span>This use is not deleted yet. It will only be removed after you save changes.</span>
                        </div>
                        <button type="button" class="admin-button admin-button-small admin-undo-remove">Undo removal</button>
                    </div>
                `;
                list.prepend(item);
                item.querySelector('textarea').focus();
                window.adminToast('Blank medicinal-use form opened at the top. Save changes when it is ready.', 'info');
                index += 1;
            });
        });
    </script>
@endpush
