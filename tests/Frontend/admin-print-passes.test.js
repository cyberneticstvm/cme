import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const adminScript = readFileSync(new URL('../../public/js/admin.js', import.meta.url), 'utf8');

function openRegister(registrationIds, sessionStorage) {
    const checkboxes = registrationIds.map(value => ({
        value,
        dataset: { printPass: value },
        removeAttribute() {},
        addEventListener(_, listener) { this.change = listener; },
        focus() {},
    }));
    const summary = {};
    const input = {};
    const clear = { addEventListener(_, listener) { this.click = listener; } };
    const generate = {};
    const controls = {
        '[data-print-selection]': summary,
        '[data-print-clear]': clear,
        '[data-print-input]': input,
        'button[type="submit"]': generate,
    };
    const printForm = { querySelector: selector => controls[selector] };

    runInNewContext(adminScript, {
        document: {
            querySelector: selector => selector === '[data-print-passes]' ? printForm : null,
            querySelectorAll: selector => selector === '[data-print-pass]' ? checkboxes : [],
            addEventListener() {},
        },
        window: { addEventListener() {} },
        sessionStorage,
    });

    return { checkboxes, input, summary, clear, generate };
}

test('selecting passes on multiple register pages submits every selected registration', () => {
    const saved = new Map();
    const storage = {
        getItem: key => saved.get(key) ?? null,
        setItem: (key, value) => saved.set(key, value),
    };
    const firstPage = openRegister(['1', '2', '3'], storage);
    for (const checkbox of firstPage.checkboxes) {
        assert.ok(!checkbox.disabled);
        checkbox.checked = true;
        checkbox.change();
    }

    const nextPage = openRegister(['51'], storage);
    const [checkbox] = nextPage.checkboxes;
    checkbox.checked = true;
    checkbox.change();

    assert.equal(nextPage.input.name, 'registration_ids');
    assert.deepEqual(JSON.parse(nextPage.input.value), ['1', '2', '3', '51']);
    assert.equal(nextPage.summary.textContent, '4 passes selected');
    assert.equal(nextPage.generate.disabled, false);

    const previousPage = openRegister(['1', '2', '3'], storage);
    assert.ok(previousPage.checkboxes.every(input => input.checked));
    previousPage.clear.click();
    assert.equal(previousPage.input.value, '[]');
    assert.equal(previousPage.generate.disabled, true);
});
