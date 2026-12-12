(() => {
    'use strict';
    const root = document.getElementById('sgap-pinterest-controls');
    if (!root) return;
    const env = root.querySelector('#sgap-pinterest-env');
    const board = root.querySelector('#sgap-pinterest-board');
    const boardSetting = root.closest('form')?.elements.namedItem('sgap_pinterest_board_id');
    const image = root.querySelector('#sgap-pinterest-image');
    const result = root.querySelector('#sgap-pinterest-result');
    const buttons = Array.from(root.querySelectorAll('button[data-op]'));
    let busy = false;
    let savedEnv = env.value;
    function syncBoardSetting(selected) {
        // The main settings form submits every tab, including the Publishing board field.
        if (boardSetting) {
            boardSetting.defaultValue = selected;
            boardSetting.value = selected;
        }
    }
    function resetBoards(items = [], selected = '') {
        board.replaceChildren(new Option('Select a board', ''));
        for (const item of items) board.add(new Option(item.name, item.id));
        if (selected) board.value = selected;
    }
    function report(message, url) {
        result.textContent = message;
        if (url) {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = ' Open pin';
            result.append(link);
        }
    }
    root.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-op]');
        if (!button || busy) return;
        event.preventDefault();
        const op = button.dataset.op;
        if (op === 'disconnect' && !window.confirm('Disconnect Pinterest and remove locally stored tokens?')) return;
        if (op === 'test' && !window.confirm('Create one test pin in ' + savedEnv + ' on the saved board?')) return;
        if (op === 'environment' && env.value !== savedEnv && !window.confirm('Change environment and clear the selected board? Save other settings first.')) return;
        busy = true;
        buttons.forEach(b => b.disabled = true);
        report('Working…');
        try {
            const body = new URLSearchParams({
                action: 'sgap_pinterest_controls', nonce: root.dataset.nonce,
                op, env: env.value, board: board.value, image: image.value
            });
            const response = await fetch(root.dataset.ajax, {
                method: 'POST', credentials: 'same-origin', body
            });
            const json = await response.json();
            if (!response.ok || !json.success) throw new Error(json.data?.message || 'Request failed (HTTP ' + response.status + ').');
            if (op === 'boards') {
                resetBoards(json.data.items, json.data.selected);
                report(json.data.items.length + ' boards loaded.');
            } else if (op === 'environment') {
                if (savedEnv !== json.data) {
                    resetBoards();
                    syncBoardSetting('');
                }
                savedEnv = json.data;
                report('Environment saved: ' + savedEnv + '. Fetch boards before publishing.');
            } else if (op === 'save_board') {
                syncBoardSetting(json.data.selected);
                report('Board saved: ' + json.data.selected);
            } else if (op === 'test') {
                report('Test pin created: ' + json.data.id + ' (' + savedEnv + ').', json.data.url);
            } else if (op === 'disconnect') {
                resetBoards();
                syncBoardSetting('');
                report('Disconnected. Reload this settings page to update credential status.');
            }
        } catch (error) {
            report(error.message || 'Pinterest request failed.');
        } finally {
            busy = false;
            buttons.forEach(b => b.disabled = false);
        }
    });
})();
