export function mountPlanningRepeaters() {
    const addButtons = document.querySelectorAll('[data-add-row]');
    addButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const key = button.getAttribute('data-add-row');
            const container = button.closest(`[data-repeater="${key}"]`);
            if (!container) {
                return;
            }
            const rowsWrapper = container.querySelector('[data-rows]');
            if (!rowsWrapper) {
                return;
            }
            const rows = rowsWrapper.querySelectorAll('[data-row]');
            const template = rows[rows.length - 1];
            if (!template) {
                return;
            }

            const nextIndex = rows.length;
            const clone = template.cloneNode(true);
            clone.querySelectorAll('input, select, textarea').forEach((field) => {
                const name = field.getAttribute('name');
                if (name) {
                    field.setAttribute('name', name.replace(/\[\d+]/, `[${nextIndex}]`));
                }
                if (field.type === 'checkbox') {
                    field.checked = false;
                } else if (field.tagName === 'SELECT') {
                    field.selectedIndex = 0;
                } else if (field.type === 'number') {
                    field.value = '0';
                } else {
                    field.value = '';
                }
            });

            rowsWrapper.appendChild(clone);
            const firstInput = clone.querySelector('input, select');
            if (firstInput) {
                firstInput.focus();
            }
        });
    });
}
