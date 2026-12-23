// Run from the built module repository with jquery@3 and jsdom@24 installed.
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {JSDOM} = require('jsdom');
for (const brand of ['WebwinkelKeur', 'TrustProfile']) {
    const path = brand + '/view/adminhtml/templates/system/config/button/button.phtml';
    const script = readFileSync(path, 'utf8').split('<script>')[1].split('</script>')[0]
        .replace(/<\?=.*?\?>/, '"/import"');
    const {window} = new JSDOM('<button id=import_button></button><span id=stats_result></span>');
    const $ = require('jquery')(window);
    let ajax;
    function Request(url, options) { ajax = options; options.onCreate(); }
    new Function('require', 'Ajax', script)((deps, init) => init($), {Request});
    $('#import_button').trigger('click');
    const messages = [
        {success: false, text: 'Webshop ID: <b>123</b> — <i>Error</i>'},
        {success: true, text: '<em>Store</em> & Co: Score 9/10 with 2 reviews'}
    ];
    ajax.onSuccess({status: 200, responseJSON: {messages}});
    const result = $('#stats_result');
    assert.equal(result.find('*').length, 2);
    for (const msg of messages) {
        const type = msg.success ? 'success' : 'error';
        assert.equal(result.find('.valued-' + type + '-import').text(), msg.text);
    }
    ajax.onSuccess({status: 202, statusText: '<b>Pending</b>'});
    assert.equal(result.children().length, 0);
    assert.equal(result.text(), '<b>Pending</b>');
    console.log(brand, 'passed');
}
