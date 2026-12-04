const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const source = fs.readFileSync(path.join(__dirname, '../steamgears-autopilot/assets/menu.js'), 'utf8');

function fixture({expanded = false, hasMore = true} = {}) {
    function element(initial = []) {
        const classes = new Set(initial), attributes = new Map(), handlers = new Map();
        const el = {classList: {add: name => classes.add(name), contains: name => classes.has(name),
            toggle(name, force) { if (force) classes.add(name); else classes.delete(name); }},
            setAttribute: (name, value) => attributes.set(name, value),
            getAttribute: name => attributes.get(name) ?? null,
            removeAttribute: name => attributes.delete(name),
            addEventListener: (name, fn) => handlers.set(name, fn),
            focus() { el.focused = true; },
            fire(name, key) { const event = {key, prevented: false, stopped: false,
                preventDefault() { this.prevented = true; }, stopPropagation() { this.stopped = true; }};
                handlers.get(name)?.(event); return event; },
            click() { return el.fire('click'); }};
        return el;
    }
    const menu = element(), more = element(expanded ? ['is-open'] : []), toggle = element(), label = element();
    label.setAttribute('href', 'admin.php?page=sgap-group-create');
    more.parentNode = menu;
    more.querySelector = () => toggle;
    const document = {querySelector: () => hasMore ? more : null,
        querySelectorAll: () => [label], addEventListener: (name, fn) => fn()};
    vm.runInNewContext(source, {document});
    return {menu, more, toggle, label};
}

test('group labels are not fake keyboard navigation links even without More', () => {
    const {label} = fixture({hasMore: false});
    assert.equal(label.getAttribute('href'), null);
    assert.equal(label.getAttribute('tabindex'), '-1');
});
test('Escape closes More and returns focus to its toggle', () => {
    const {menu, toggle} = fixture({expanded: true});
    const event = menu.fire('keydown', 'Escape');
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(menu.classList.contains('sgap-more-open'), false);
    assert.equal(toggle.focused, true);
    assert.equal(event.prevented, true);
    assert.equal(event.stopped, true);
});
test('Escape while closed does not intercept WordPress keyboard handling', () => {
    const {menu, toggle} = fixture();
    const event = menu.fire('keydown', 'Escape');
    assert.equal(event.prevented, false);
    assert.equal(event.stopped, false);
    assert.equal(toggle.focused, undefined);
});
test('existing click and Space behavior stays in sync with aria-expanded', () => {
    const {menu, toggle} = fixture();
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(toggle.click().prevented, true);
    assert.equal(toggle.getAttribute('aria-expanded'), 'true');
    assert.equal(toggle.fire('keydown', ' ').prevented, true);
    assert.equal(toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(menu.classList.contains('sgap-more-open'), false);
});
