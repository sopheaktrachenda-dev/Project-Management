(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function showToast(message) {
        let toast = document.getElementById('tf-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'tf-toast';
            toast.className = 'toast';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('show');
        clearTimeout(toast._timer);
        toast._timer = setTimeout(() => toast.classList.remove('show'), 2600);
    }

    // 1. Backlog Drag & Drop Reorder
    const backlogBody = document.querySelector('[data-backlog-reorder]');
    if (backlogBody) {
        const reorderUrl = backlogBody.getAttribute('data-reorder-url');
        let draggedRow = null;

        backlogBody.addEventListener('dragstart', (event) => {
            const row = event.target.closest('.backlog-row');
            if (!row) return;
            draggedRow = row;
            row.classList.add('dragging');
            event.dataTransfer.effectAllowed = 'move';
        });

        backlogBody.addEventListener('dragend', () => {
            if (!draggedRow) return;
            draggedRow.classList.remove('dragging');
            draggedRow = null;

            const itemIds = Array.from(backlogBody.querySelectorAll('.backlog-row'))
                .map((row) => Number(row.getAttribute('data-item-id')));

            fetch(reorderUrl, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ item_ids: itemIds }),
            })
                .then((res) => {
                    if (!res.ok) throw new Error('Failed to save backlog order');
                    backlogBody.querySelectorAll('.backlog-order-num').forEach((cell, idx) => {
                        cell.textContent = '#' + (idx + 1);
                    });
                    showToast('Backlog order saved');
                })
                .catch(() => showToast('Could not save order — please reload'));
        });

        backlogBody.addEventListener('dragover', (event) => {
            event.preventDefault();
            if (!draggedRow) return;
            const target = event.target.closest('.backlog-row');
            if (!target || target === draggedRow) return;
            const rect = target.getBoundingClientRect();
            const after = (event.clientY - rect.top) > rect.height / 2;
            if (after) {
                target.after(draggedRow);
            } else {
                target.before(draggedRow);
            }
        });
    }

    // 2. Board Drag & Drop Status Moves
    const board = document.querySelector('[data-kanban-board]');
    if (board) {
        let draggedCard = null;

        function refreshColumnCounts() {
            board.querySelectorAll('.board-column').forEach((col) => {
                const count = col.querySelectorAll('.board-card').length;
                const limitRaw = col.getAttribute('data-wip-limit');
                const limit = limitRaw !== '' && limitRaw !== null ? Number(limitRaw) : null;
                const counter = col.querySelector('[data-col-count]');
                if (counter) {
                    counter.textContent = limit !== null ? `${count} / ${limit}` : String(count);
                }
                const overWip = limit !== null && count > limit;
                col.classList.toggle('wip-exceeded', overWip);
                const wipBadge = col.querySelector('[data-wip-badge]');
                if (wipBadge) {
                    wipBadge.style.display = overWip ? 'inline-flex' : 'none';
                }
            });
        }

        board.addEventListener('dragstart', (event) => {
            const card = event.target.closest('.board-card');
            if (!card) return;
            draggedCard = card;
            card.classList.add('dragging');
            event.dataTransfer.effectAllowed = 'move';
        });

        board.addEventListener('dragend', () => {
            if (draggedCard) {
                draggedCard.classList.remove('dragging');
                draggedCard = null;
            }
            board.querySelectorAll('.board-column').forEach((col) => col.classList.remove('drag-over'));
        });

        board.querySelectorAll('.board-column').forEach((col) => {
            col.addEventListener('dragover', (event) => {
                event.preventDefault();
                col.classList.add('drag-over');
            });

            col.addEventListener('dragleave', (event) => {
                if (!col.contains(event.relatedTarget)) {
                    col.classList.remove('drag-over');
                }
            });

            col.addEventListener('drop', (event) => {
                event.preventDefault();
                col.classList.remove('drag-over');
                if (!draggedCard) return;

                const targetStatus = col.getAttribute('data-status');
                const currentStatus = draggedCard.getAttribute('data-status');
                if (targetStatus === currentStatus) return;

                const moveUrl = draggedCard.getAttribute('data-move-url');
                const previousColumnBody = draggedCard.parentElement;
                const targetBody = col.querySelector('.board-col-body');
                targetBody.appendChild(draggedCard);
                draggedCard.setAttribute('data-status', targetStatus);
                refreshColumnCounts();

                fetch(moveUrl, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ status: targetStatus }),
                })
                    .then((res) => {
                        if (!res.ok) throw new Error('Move failed');
                        return res.json();
                    })
                    .then((data) => {
                        const ageEl = draggedCard?.querySelector('[data-card-age]');
                        if (ageEl && typeof data.age_working_days === 'number') {
                            ageEl.textContent = data.age_working_days + ' wd';
                        }
                        const reopenEl = draggedCard?.querySelector('[data-reopen-badge]');
                        if (reopenEl && typeof data.reopened_count === 'number') {
                            if (data.reopened_count > 0) {
                                reopenEl.textContent = 'Reopened ×' + data.reopened_count;
                                reopenEl.style.display = 'inline-flex';
                            }
                        }
                        showToast('Card moved — history saved');
                    })
                    .catch(() => {
                        previousColumnBody.appendChild(draggedCard);
                        draggedCard.setAttribute('data-status', currentStatus);
                        refreshColumnCounts();
                        showToast('Could not move card — reverted');
                    });
            });
        });
    }

    // 3. Project Profile Live Suggestion
    const profileForm = document.querySelector('[data-profile-suggester]');
    if (profileForm) {
        const teamInput = profileForm.querySelector('[name="team_size"]');
        const durationInput = profileForm.querySelector('[name="duration_weeks"]');
        const extInput = profileForm.querySelector('[name="has_external_customer"]');
        const contractInput = profileForm.querySelector('[name="has_contract"]');
        const critInput = profileForm.querySelector('[name="criticality"]');
        const profileSelect = profileForm.querySelector('[name="profile"]');
        const suggestedBox = profileForm.querySelector('[data-suggested-text]');
        const suggestedBadge = profileForm.querySelector('[data-suggested-badge]');
        const acceptBtn = profileForm.querySelector('[data-accept-suggestion]');

        let latestSuggestion = 'standard';

        function computeSuggestion() {
            const team = Number(teamInput?.value || 0);
            const duration = Number(durationInput?.value || 0);
            const ext = Boolean(extInput?.checked);
            const contract = Boolean(contractInput?.checked);
            const crit = critInput?.value || 'medium';

            let suggestion = 'standard';
            let reason = 'Exceeds Lite thresholds without requiring Formal governance.';

            if (ext || contract || crit === 'high') {
                suggestion = 'formal';
                const reasons = [];
                if (ext) reasons.push('external customer');
                if (contract) reasons.push('contract');
                if (crit === 'high') reasons.push('high criticality');
                reason = 'Because project has: ' + reasons.join(', ') + '.';
            } else if (team > 0 && team <= 3 && duration > 0 && duration <= 6) {
                suggestion = 'lite';
                reason = 'Because team ≤ 3 and duration ≤ 6 weeks (Sprints page will be hidden).';
            }

            latestSuggestion = suggestion;
            if (suggestedBadge) {
                suggestedBadge.textContent = suggestion.charAt(0).toUpperCase() + suggestion.slice(1);
            }
            if (suggestedBox) {
                suggestedBox.textContent = reason;
            }
        }

        [teamInput, durationInput, extInput, contractInput, critInput].forEach((el) => {
            if (el) el.addEventListener('input', computeSuggestion);
            if (el) el.addEventListener('change', computeSuggestion);
        });

        if (acceptBtn && profileSelect) {
            acceptBtn.addEventListener('click', () => {
                profileSelect.value = latestSuggestion;
                showToast('Accepted suggested profile: ' + latestSuggestion.toUpperCase());
            });
        }

        computeSuggestion();
    }

    // 4. Bug Report Notification Preview
    const bugForm = document.querySelector('[data-bug-preview-form]');
    if (bugForm) {
        const severitySelect = bugForm.querySelector('[name="severity"]');
        const relatedSelect = bugForm.querySelector('[name="related_item_id"]');
        const previewBox = bugForm.querySelector('[data-notify-preview]');
        const routingBox = bugForm.querySelector('[data-routing-preview]');
        const pmAndPo = JSON.parse(bugForm.getAttribute('data-pm-po') || '[]');
        const activeSprintName = bugForm.getAttribute('data-active-sprint') || '';

        function updatePreview() {
            const severity = severitySelect?.value || 's3';
            const selectedOption = relatedSelect?.options[relatedSelect.selectedIndex];
            const devName = selectedOption?.getAttribute('data-assignee-name') || '';
            const devId = selectedOption?.getAttribute('data-assignee-id') || '';

            if (severity === 's1') {
                routingBox.textContent = activeSprintName
                    ? `S1 Critical: Will be added directly to active sprint "${activeSprintName}".`
                    : 'S1 Critical: No active sprint found — will be placed at the top of the backlog.';

                const list = [...pmAndPo];
                if (devId && devName && !list.some((u) => String(u.id) === String(devId))) {
                    list.push({ id: devId, name: devName, role: 'Item Dev' });
                }
                previewBox.innerHTML = list.length
                    ? list.map((u) => `<span class="badge badge-danger">${u.name} (${u.role})</span>`).join(' ')
                    : '<span class="text-soft">No PM/PO or assigned developer found to notify.</span>';
            } else if (severity === 's2') {
                routingBox.textContent = 'S2 High: Flagged for PM and PO — "plan within 1 working day".';
                previewBox.innerHTML = pmAndPo.length
                    ? pmAndPo.map((u) => `<span class="badge badge-warning">${u.name} (${u.role})</span>`).join(' ')
                    : '<span class="text-soft">No PM/PO users found to notify.</span>';
            } else {
                routingBox.textContent = `${severity.toUpperCase()}: Placed at the top of the backlog with label "Needs triage".`;
                previewBox.innerHTML = '<span class="text-soft">No immediate notifications will be sent. Item will be queued for triage.</span>';
            }
        }

        severitySelect?.addEventListener('change', updatePreview);
        relatedSelect?.addEventListener('change', updatePreview);
        updatePreview();
    }

    // 5. Sprint Start Checklist Live Capacity Check
    const sprintStartForm = document.querySelector('[data-sprint-start-form]');
    if (sprintStartForm) {
        const totalPoints = Number(sprintStartForm.getAttribute('data-total-points') || 0);
        const capInput = sprintStartForm.querySelector('[name="capacity_points"]');
        const noteGroup = sprintStartForm.querySelector('[data-over-capacity-group]');
        const noteInput = sprintStartForm.querySelector('[name="over_capacity_note"]');
        const statusBadge = sprintStartForm.querySelector('[data-capacity-badge]');

        function updateCapacityCheck() {
            const cap = Number(capInput?.value || 0);
            const over = capInput?.value !== '' && totalPoints > cap;
            if (noteGroup) {
                noteGroup.style.display = over ? 'block' : 'none';
            }
            if (noteInput) {
                noteInput.required = over;
            }
            if (statusBadge) {
                statusBadge.className = over ? 'badge badge-danger' : 'badge badge-success';
                statusBadge.textContent = over
                    ? `${totalPoints} / ${cap} pts (Over capacity — note required)`
                    : `${totalPoints} / ${cap} pts (Within capacity)`;
            }
        }

        capInput?.addEventListener('input', updateCapacityCheck);
        updateCapacityCheck();
    }

    // 6. Demo Login Quick Fill
    document.querySelectorAll('[data-fill-login]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.querySelector('input[name="email"]');
            const passInput = document.querySelector('input[name="password"]');
            if (emailInput) emailInput.value = btn.getAttribute('data-email') || '';
            if (passInput) passInput.value = btn.getAttribute('data-password') || '';
        });
    });
})();
