const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const script = fs.readFileSync(path.join(__dirname, '../public/js/module-c-validation.js'), 'utf8');
const csrf = 'a'.repeat(64);

function submit(action, { id = '1', token = csrf, fields = [], available } = {}) {
    const feedback = { setAttribute() {} };
    const listeners = {};
    const form = {
        dataset: { available },
        elements: { namedItem: (key) => ({ value: key === 'id' ? id : token }) },
        querySelectorAll: () => fields,
        append: (element) => assert.equal(element, feedback),
        addEventListener: (event, callback) => { listeners[event] = callback; },
        reportValidity: () => fields.every((field) => !field.error),
    };
    vm.runInNewContext(script, {
        document: { querySelectorAll: () => [form], createElement: () => feedback },
    });
    let allowed = true;
    listeners.submit({ submitter: { value: action }, preventDefault() { allowed = false; } });
    return allowed;
}

function field(name, value, required = true, maxLength = 13) {
    return { name, value, required, maxLength, setCustomValidity(error) { this.error = error; } };
}

for (const action of ['publier', 'modifier', 'envoyer', 'accepter', 'refuser', 'annuler', 'fermer', 'masquer', 'retablir']) {
    assert.equal(submit(action), true, action);
    assert.equal(submit(action, { token: '' }), false, action);
    if (action !== 'publier') assert.equal(submit(action, { id: '2147483648' }), false, action);
}
assert.equal(submit('inconnue'), false);
assert.equal(submit('publier', { fields: [field('titre', '   ')] }), false);
assert.equal(submit('modifier', { fields: [field('titre', 'é'.repeat(151), true, 150)] }), false);
assert.equal(submit('envoyer', { fields: [field('message', 'a'.repeat(2001), false, 2000)] }), false);
assert.equal(submit('envoyer', { fields: [field('quantite', '', false)] }), true);
for (const value of ['0', '-1', '1e2', '0.0001']) {
    assert.equal(submit('publier', { fields: [field('quantite', value)] }), false, value);
}
assert.equal(submit('envoyer', { fields: [field('quantite', '2,001')], available: '2.000' }), false);
assert.equal(submit('envoyer', { fields: [field('quantite', '2,000')], available: '2.000' }), true);
console.log('Contrôles JavaScript Module C réussis.');
