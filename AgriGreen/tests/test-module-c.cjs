const assert = require('node:assert/strict');
const { execFileSync } = require('node:child_process');
const { randomBytes } = require('node:crypto');

const port = process.env.AGRIGREEN_TEST_PORT || '8018';
assert.match(port, /^\d{4,5}$/);
const base = 'http://127.0.0.1:' + port + '/index.php?';
const php = process.argv[2] || 'php';
const databaseName = process.env.AGRIGREEN_TEST_DB || 'agrigreen_module_c_s12_test';
assert.match(databaseName, /^agrigreen_module_c_s12_test(?:_[a-z0-9_]+)?$/);
const dsn = 'mysql:host=127.0.0.1;port=3306;dbname=' + databaseName + ';charset=utf8mb4';
const suffix = Date.now().toString(36);
const password = randomBytes(18).toString('base64url');
const credentials = role => ({
    name: role + '_' + suffix, email: role + '_' + suffix + '@example.test', password
});

class Browser {
    cookie = '';

    async request(page, status = 200, fields = undefined) {
        const response = await fetch(base + 'page=' + page, {
            method: fields ? 'POST' : 'GET',
            body: fields && new URLSearchParams(fields),
            redirect: 'manual',
            headers: { Cookie: this.cookie }
        });
        const session = response.headers.getSetCookie()[0];
        if (session) this.cookie = session.split(';')[0];
        const body = await response.text();
        assert.equal(response.status, status, page + ' ' + JSON.stringify(fields) + ' ' + body.replace(/<[^>]+>/g, ' ').slice(-400));
        return body;
    }

    async token(page, action) {
        const body = await this.request(page);
        const forms = [...body.matchAll(/<form\b[\s\S]*?<\/form>/g)].map(match => match[0]);
        const form = action
            ? forms.find(value => value.includes('name="action" value="' + action + '"'))
            : forms.find(value => value.includes('data-validation-kind="account"') || value.includes('data-validation-kind="login"'));
        assert.ok(form, 'Missing form: ' + page + '/' + action);
        return form.match(/name="csrf" value="([0-9a-f]{64})"/)[1];
    }

    async login(data) {
        const csrf = await this.token('connexion');
        const anonymous = this.cookie;
        await this.request('connexion', 303, { ...data, csrf });
        assert.notEqual(anonymous, this.cookie);
    }
}

function database(...args) {
    return execFileSync(php, args, { env: { ...process.env, AGRIGREEN_DSN: dsn } }).toString().trim();
}

async function run() {
    const guard = await fetch(base + 'page=connexion', { signal: AbortSignal.timeout(4000) });
    assert.equal(guard.status, 200, 'Start the isolated 8018 server as documented');
    // Provision directly in the verified test schema. HTTP login verifies the server uses that schema.
    for (const [label, role] of [['owner','user'], ['buyer','user'], ['stranger','user'], ['admin','admin']]) {
        const data = credentials(label);
        database('-r', 'require "app/bootstrap.php"; if (database()->query("SELECT DATABASE()")->fetchColumn() !== $argv[5]) exit(2); (new UserController(database()))->create(new UserModel($argv[1],$argv[2],$argv[3],$argv[4]));',
            data.name, data.email, role, data.password, databaseName);
    }
    const owner = new Browser(), buyer = new Browser(), stranger = new Browser(), admin = new Browser();
    for (const [browser, label] of [[owner,'owner'],[buyer,'buyer'],[stranger,'stranger'],[admin,'admin']]) {
        await browser.login(credentials(label));
    }
    const ownerCsrf = await owner.token('residus', 'create');
    const buyerCsrf = await buyer.token('residus', 'create');
    const strangerCsrf = await stranger.token('residus', 'create');
    const post = (browser, csrf, action, fields, status = 303, page = 'residus') =>
        browser.request(page, status, { action, csrf, ...fields });
    const listing = { titre: 'S12 ' + suffix, type: 'Paille', quantite: '1.50', unite: 't', localisation: 'Sfax' };
    await post(owner, 'invalid', 'create', listing, 403);
    await post(owner, ownerCsrf, 'create', { ...listing, quantite:'0' }, 422);
    await post(owner, ownerCsrf, 'create', { ...listing, unite:'invalid' }, 422);
    await post(owner, ownerCsrf, 'create', { ...listing, localisation:'123' }, 422);
    await post(owner, ownerCsrf, 'create', { ...listing, titre:'x'.repeat(121) }, 422);
    await post(owner, ownerCsrf, 'create', listing);
    const catalogue = await buyer.request('residus&format=fragment&titre=' + encodeURIComponent(listing.titre) + '&type=Paille&localisation=Sfax&min=1490&max=1510&unite=kg');
    assert.match(catalogue, /1 résultat/);
    const id = catalogue.match(/page=residus&amp;id=(\d+)/)[1];
    assert.match(await buyer.request('residus&id='+id), new RegExp(credentials('owner').name));
    assert.match(await buyer.request('residus&format=fragment&titre='+encodeURIComponent("x%' OR 1=1 --")), /Aucun résultat/);
    assert.match(await buyer.request('residus&format=fragment&titre='+encodeURIComponent(listing.titre)+'&min=1&unite=L'), /Aucun résultat/);
    assert.match(await buyer.request('residus&format=fragment&min=2&max=1',422), /minimale/);
    await post(buyer, buyerCsrf, 'update', { id, ...listing }, 422);
    await post(owner, ownerCsrf, 'update', { id, ...listing, titre: listing.titre + ' modifiée' });
    await post(owner, ownerCsrf, 'request', { id, quantite:'1', message:'Propre annonce' }, 422);
    await post(buyer, ownerCsrf, 'request', { id, quantite:'1', message:'CSRF étranger' }, 403);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'1.51', message:'Trop' }, 422);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'0.2', message:'' }, 422);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'0.2', message:'x'.repeat(1001) }, 422);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'0.25', message:'Première demande' });
    const received = await owner.request('residus');
    assert.match(received, new RegExp(credentials('buyer').name));
    const demand = received.match(/name="action" value="accept">\s*<input type="hidden" name="id" value="(\d+)"/)[1];
    await post(stranger, strangerCsrf, 'edit-request', { id:demand, quantite:'0.4', message:'Intrusion' }, 422);
    await post(buyer, buyerCsrf, 'edit-request', { id:demand, quantite:'0.4', message:'<script>texte</script>' });
    const sent = await buyer.request('residus');
    assert.ok(sent.includes('&lt;script&gt;texte&lt;/script&gt;') && !sent.includes('<script>texte</script>'));
    await post(stranger, strangerCsrf, 'accept', { id:demand }, 422);
    await post(owner, ownerCsrf, 'accept', { id:demand });
    await post(owner, ownerCsrf, 'reject', { id:demand }, 422);
    await post(buyer, buyerCsrf, 'edit-request', { id:demand, quantite:'0.1', message:'Déjà traitée' }, 422);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'1.11', message:'Stock alloué' }, 422);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'0.1', message:'À refuser' });
    const rejected = (await owner.request('residus')).match(/name="action" value="reject">\s*<input type="hidden" name="id" value="(\d+)"/)[1];
    await post(owner, ownerCsrf, 'reject', { id:rejected });
    await post(buyer, buyerCsrf, 'request', { id, quantite:'0.1', message:'À annuler' });
    const cancelled = (await buyer.request('residus')).match(/name="action" value="cancel">\s*<input type="hidden" name="id" value="(\d+)"/)[1];
    await post(buyer, buyerCsrf, 'cancel', { id:cancelled });
    await post(owner, ownerCsrf, 'delete', { id }, 422);
    await buyer.request('admin-annonces', 403);
    await buyer.request('admin-residus-statistiques&format=json', 403);
    const adminCsrf = await admin.token('admin-annonces&id='+id, 'hide');
    await post(admin, 'invalid', 'hide', { id }, 403, 'admin-annonces');
    await post(admin, adminCsrf, 'hide', { id }, 303, 'admin-annonces');
    await buyer.request('residus&id='+id,404);
    assert.match(await buyer.request('residus&format=fragment&statut=masquee&titre='+encodeURIComponent(listing.titre)), /Aucun résultat/);
    assert.match(await admin.request('admin-annonces&format=fragment&statut=masquee&titre='+encodeURIComponent(listing.titre)), /3 demande\(s\)/);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'0.1', message:'Annonce masquée' }, 422);
    await post(admin, adminCsrf, 'show', { id }, 303, 'admin-annonces');
    assert.match(await admin.request('admin-annonces&id='+id), /Demandes associées \(3\)/);
    await post(owner, ownerCsrf, 'close', { id });
    assert.match(await owner.request('residus&id='+id), /Fermée/);
    await post(buyer, buyerCsrf, 'request', { id, quantite:'0.1', message:'Annonce fermée' }, 422);
    await post(admin, adminCsrf, 'show', { id }, 422, 'admin-annonces');
    await post(owner, ownerCsrf, 'create', { ...listing, titre: listing.titre + ' supprimable' });
    const removable = (await owner.request('residus&format=fragment&titre='+encodeURIComponent(listing.titre+' supprimable'))).match(/page=residus&amp;id=(\d+)/)[1];
    await post(owner, ownerCsrf, 'delete', { id:removable });
    await owner.request('residus&id='+removable,404);
    await post(owner, ownerCsrf, 'create', { ...listing, titre: listing.titre + ' récente' });
    await post(owner, ownerCsrf, 'create', { ...listing, titre: listing.titre + ' dernière' });
    const filter = '&format=fragment&titre='+encodeURIComponent(listing.titre);
    assert.match(await buyer.request('residus'+filter+'&tri=ancien'), /récente[\s\S]*dernière/);
    assert.match(await buyer.request('residus'+filter+'&tri=recent'), /dernière[\s\S]*récente/);
    for (let number = 1; number <= 13; number++) {
        await post(owner, ownerCsrf, 'create', { ...listing, titre: 'Pagination ' + suffix + ' ' + number });
    }
    const pagination = 'residus&format=fragment&tri=recent&titre=' + encodeURIComponent('Pagination ' + suffix);
    const firstPage = await buyer.request(pagination);
    const secondPage = await buyer.request(pagination + '&p=2');
    const thirdPage = await buyer.request(pagination + '&p=3');
    assert.match(firstPage, /Page 1 sur 3/);
    assert.match(secondPage, /Page 2 sur 3/);
    assert.equal((firstPage.match(/<article/g) || []).length, 5);
    assert.equal((secondPage.match(/<article/g) || []).length, 5);
    assert.equal((thirdPage.match(/<article/g) || []).length, 3);
    const adminPages = await admin.request('admin-annonces&format=fragment&titre='+encodeURIComponent('Pagination '+suffix));
    assert.match(adminPages, /Page 1 sur 3/);
    assert.equal((adminPages.match(/<th scope="row"/g) || []).length, 5);
    const stats = JSON.parse(await admin.request('admin-residus-statistiques&format=json'));
    assert.ok(Number(stats.ann.fermees) > 0 && stats.dem['Acceptée'] > 0 && stats.dem['Refusée'] > 0);
    assert.equal(stats.rate, Math.round(1000 * stats.dem['Acceptée'] / (stats.dem['Acceptée'] + stats.dem['Refusée'])) / 10);
    await buyer.request('admin-residus-impact&format=json', 403);
    const impact = JSON.parse(await admin.request('admin-residus-impact&format=json&du=2000-01-01&au=2000-01-02'));
    assert.equal(Number(impact.totals.publie), 0);
    assert.equal(impact.totals.taux, null);
    await admin.request('admin-residus-impact');
    await buyer.request('residus-recommandations');
    await buyer.request('residus-recommandations&format=fragment&type=Paille&localisation=Sfax&quantite=0&unite=kg', 422);
    assert.match(await buyer.request('residus-recommandations&format=fragment&type=Paille&localisation=Sfax&quantite=1000&unite=kg'), /100 %/);
    const taskIds = JSON.parse(database('-r',
        'require "app/bootstrap.php"; $db=database(); $q=$db->prepare("SELECT id FROM users WHERE email=?"); $q->execute([$argv[1]]); $owner=(int)$q->fetchColumn(); $q->execute([$argv[2]]); $assignee=(int)$q->fetchColumn(); if(!$owner||!$assignee) exit(3); $insert=$db->prepare("INSERT INTO equipements (user_id,nom,type,etat,date_acquisition) VALUES (?,?,?,?,?)"); $insert->execute([$owner,"Task equipment ".$argv[3],"Tracteur","Opérationnel",date("Y-m-d")]); $equipment=(int)$db->lastInsertId(); $insert->execute([$owner,"Filter sprayer ".$argv[3],"Pulvérisateur","Hors service","2020-06-01"]); $insert->execute([$owner,"Filter tractor ".$argv[3],"Tracteur","Opérationnel","2020-06-01"]); echo json_encode(["equipment"=>$equipment,"assignee"=>$assignee]);',
        credentials('owner').email, credentials('buyer').email, suffix));
    const equipmentFilters = 'q=Filter&type=' + encodeURIComponent('Pulvérisateur')
        + '&etat=' + encodeURIComponent('Hors service') + '&date_from=2020-01-01&date_to=2020-12-31';
    const filteredEquipment = await owner.request('equipements&' + equipmentFilters);
    assert.match(filteredEquipment, /<summary><strong>#[^<]*Filter sprayer/);
    assert.doesNotMatch(filteredEquipment, /<summary><strong>#[^<]*Filter tractor/);
    assert.match(filteredEquipment, /1 équipement\(s\) correspondant\(s\)/);
    const filteredAdminEquipment = await admin.request('admin-equipements&' + equipmentFilters);
    assert.match(filteredAdminEquipment, /<summary><strong>#[^<]*Filter sprayer/);
    assert.doesNotMatch(filteredAdminEquipment, /<summary><strong>#[^<]*Filter tractor/);
    await owner.request('equipements&date_from=2024-12-31&date_to=2024-01-01', 422);
    const taskTitle = 'Task E2E ' + suffix;
    const taskToken = await owner.token('taches-equipement', 'create');
    await owner.request('taches-equipement', 303, {
        csrf: taskToken, action: 'create', equipment_id: taskIds.equipment,
        assigned_to: taskIds.assignee, title: taskTitle, description: 'Route integration test', due_date: ''
    });
    assert.match(await buyer.request('taches-equipement'), new RegExp(taskTitle));
    assert.doesNotMatch(await stranger.request('taches-equipement'), new RegExp(taskTitle));
    assert.match(await admin.request('admin-taches-equipement'), new RegExp(taskTitle));
    const taskId = Number(database('-r',
        'require "app/bootstrap.php"; $q=database()->prepare("SELECT id FROM equipment_tasks WHERE title=?"); $q->execute([$argv[1]]); echo (int)$q->fetchColumn();',
        taskTitle));
    const statusToken = await buyer.token('taches-equipement', 'status');
    await buyer.request('taches-equipement', 303, {
        csrf: statusToken, action: 'status', id: taskId, status: 'En cours'
    });
    assert.match(await owner.request('taches-equipement'), new RegExp('En cours'));
    const deleteToken = await owner.token('taches-equipement', 'delete');
    await owner.request('taches-equipement', 303, {
        csrf: deleteToken, action: 'delete', id: taskId
    });
    assert.doesNotMatch(await owner.request('taches-equipement'), new RegExp(taskTitle));
    const empty = JSON.parse(await admin.request('admin-residus-statistiques&format=json&du=2000-01-01&au=2000-01-02'));
    assert.equal(Number(empty.ann.total),0);
    assert.equal(empty.rate,null);
    await admin.request('admin-residus-statistiques&format=json&du=2026-02-01&au=2026-01-01',422);
    assert.match(await admin.request('admin-residus-statistiques'), /data-residus-chart="monthly"/);
    for (const page of ['agriculteur','parcelles','cultures','irrigation','equipements','depenses','conseils','archives','statistiques']) {
        await owner.request(page);
    }
    for (const page of ['admin','admin-utilisateurs','admin-articles','admin-categories']) {
        await admin.request(page);
    }
    console.log('Module C: CRUD, statistiques, recherche d’équipements, tâches affectées et permissions OK.');
}

run().catch(error => { console.error(error); process.exitCode = 1; });
