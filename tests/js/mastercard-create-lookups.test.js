const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

test('create lookups load on first modal open and preserve selected values', () => {
    const view = fs.readFileSync(path.join(__dirname, '../../resources/views/admin/mastercard/create.blade.php'), 'utf8');
    const modalHandlers = {};
    const clickHandlers = {};
    const tables = {};
    const fields = {};
    const calls = [];
    let selected;

    function $(selector) {
        return {
            one(event, handler) {
                assert.equal(event, 'shown.bs.modal');
                modalHandlers[selector] = handler;
            },
            on(event, target, handler) {
                clickHandlers[selector] = handler;
            },
            DataTable(options) {
                calls.push(selector);
                tables[selector] = options;
                return { row: () => ({ data: () => selected }) };
            },
        };
    }
    $.fn = { dataTable: { render: { text: () => ({}) } } };
    const context = {
        $, document: { getElementById: id => fields[id] ||= { value: '' } },
        getGramKontrak: () => calls.push('kontrak'),
        getGramProduksi: () => calls.push('produksi'),
    };

    const customer = view.slice(view.indexOf("    $('#List-Customer').one"), view.indexOf('    function getKodeBarang()'));
    const substance = view.slice(view.indexOf('    function substanceTable('), view.indexOf('    function getGramKontrak()'));
    vm.runInNewContext(customer + substance, context);
    assert.deepEqual(calls, []);

    modalHandlers['#List-Customer']();
    assert.equal(tables['#data_customer'].serverSide, true);
    selected = { Nama: 'Customer A' };
    clickHandlers['#data_customer tbody']();
    assert.equal(fields.customer.value, 'Customer A');

    for (const [modal, table, prefix, id, name, calculate] of [
        ['#SubstanceKontrak', '#data_substanceKontrak', 'K', 'substanceKontrak_id', 'subskontrak', 'kontrak'],
        ['#SubstanceProduksi', '#data_substanceProduksi', 'P', 'substanceProduksi_id', 'subsProduksi', 'produksi'],
    ]) {
        modalHandlers[modal]();
        assert.equal(tables[table].serverSide, true);
        selected = { id: 8, namaMc: 'Kraft', linerAtas: 125, bf: 150, linerTengah: null, cf: 100, linerBawah: 175 };
        clickHandlers[table + ' tbody']();
        assert.equal(fields[id].value, 8);
        assert.equal(fields[name].value, 'Kraft');
        assert.equal(fields[prefix + 'atas'].value, 125);
        assert.equal(fields[prefix + 'bf'].value, 150);
        assert.equal(fields[prefix + 'tengah'].value, '');
        assert.equal(fields[prefix + 'cf'].value, 100);
        assert.equal(fields[prefix + 'bawah'].value, 175);
        assert.equal(calls.at(-1), calculate);
    }
});

test('box lookup waits for the modal and still populates the form', () => {
    const view = fs.readFileSync(path.join(__dirname, '../../resources/views/admin/mastercard/create.blade.php'), 'utf8');
    let open;
    let select;
    let initialized = 0;
    const fields = {};
    const row = {
        id: 7, namaBarang: 'Box A', tipebox: 'B1', flute: 'BF',
        panjangDalamBox: 100, lebarDalamBox: 50, tinggiDalamBox: 40,
        sizeCreasCorr: 'x=200', sizeCreasConv: 'x=300',
    };
    function $(selector) {
        return {
            one(event, handler) { open = handler; },
            on(event, target, handler) { select = handler; },
            hide() {},
            show() {},
            DataTable(options) {
                initialized++;
                assert.equal(options.serverSide, true);
                return { row: () => ({ data: () => row }) };
            },
        };
    }
    const context = {
        $, document: { getElementById: id => fields[id] ||= { value: '' } },
        getID: value => value.split('=')[1],
    };
    const box = view.slice(view.indexOf("    $('#Box').one"), view.indexOf('    function getID('));
    vm.runInNewContext(box, context);
    assert.equal(initialized, 0);
    open();
    assert.equal(initialized, 1);
    select();
    assert.equal(fields.box_id.value, 7);
    assert.equal(fields.namaBarang.value, 'Box A');
    assert.equal(fields.flute.value, 'BF');
    assert.equal(fields.lebarSheet.value, 200);
    assert.equal(fields.panjangSheet.value, 300);
});
