const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');

const blade = fs.readFileSync('resources/views/farmers/id-card.blade.php', 'utf8');
const css = fs.readFileSync('public/css/farmer-id-card.css', 'utf8');
const rule = (selector) => css.slice(css.indexOf(selector + '{')).split('}')[0];
const units = (selector, property) => Number(rule(selector).match(new RegExp(`[{;]${property}:calc\\((-?[\\d.]+) \\* var\\(--u\\)\\)`))[1]);

test('the page card and the PNG export place each front field at the same spot', () => {
    const fields = { rsbsa: 'RSBSA number', ffrs: 'FFRS number', municipality: 'Registry municipality', area: 'Declared farm area', parcels: 'Mapped parcels' };
    for (const [name, label] of Object.entries(fields)) {
        const call = blade.match(new RegExp(`field\\(ctx, '${label}',.*?, (\\d+), (\\d+), (\\d+), \\d+\\);`));
        assert.ok(call, label);
        const selector = `.farmer-card-field-${name}`;
        assert.deepEqual([units(selector, 'left'), units(selector, 'top'), units(selector, 'width')], call.slice(1).map(Number), label);
    }
});

test('clipped names reserve room above capitals so Ñ and Ó keep their accents', () => {
    for (const selector of ['.farmer-card-field-name>strong', '.farmer-card-signature strong']) {
        assert.ok(units(selector, 'padding-top') >= 5, selector);
        assert.ok(units(selector, 'margin-top') < 0, `${selector} keeps its position`);
    }
});

test('printing scales the full-size layout to a CR80 card', () => {
    const print = css.slice(css.indexOf('@media print'));
    const scale = Number(print.match(/scale\(([\d.]+)\)/)[1]);
    assert.ok(Math.abs(1011 * scale / 96 * 25.4 - 85.6) < 0.05);
    assert.ok(Math.abs(638 * scale / 96 * 25.4 - 54) < 0.05);
    // Without containment the browser shrinks the whole sheet, and the card prints too small.
    assert.match(print, /contain:strict/);
    const workspace = fs.readFileSync('public/css/farmer-id-workspace.css', 'utf8');
    assert.match(workspace.slice(workspace.indexOf('@media print')), /\.mobilebar/);
});

test('the screen card is laid out at full size and scaled, so text is measured once', () => {
    const scaled = css.match(/@media screen\{\.farmer-id-card\.is-scaled\{([^}]*)\}/);
    assert.ok(scaled, 'scaled screen rule');
    assert.match(scaled[1], /width:1011px;height:638px/);
    assert.match(scaled[1], /transform:scale\(var\(--card-scale\)\)/);
    // The observer must watch the column, because the card itself no longer changes size.
    assert.match(blade, /cardResize\.observe\(card\.parentElement\)/);
    assert.ok(/^    scaleCards\(\);\r?\n    fitCardValues\(\);/m.test(blade), 'cards are scaled before the first fit');
});

test('small text stays clear of the cut edge and the download follows fitted sizes', () => {
    // Signature lines at y=550 leave the captions about 2.7 mm from the edge.
    assert.equal(units('.farmer-id-card-back>footer', 'top'), 550);
    assert.match(blade, /ctx\.moveTo\(left, 551\)/);
    // A shrunken address or value keeps the page's baseline in the download.
    assert.match(blade, /y \+ size \* \.989 \+ index \* size \* 1\.25/);
    assert.match(blade, /typeof y === 'function' \? y\(size\) : y/);
    // The download draws the QR on whole pixels instead of scaling the SVG.
    assert.match(blade, /drawQr\(ctx, qrImage, 766\.5, 284, 260\)/);
});

test('the stored signatory signature sits in the same box on the page card and in the PNG export', () => {
    // Page: the image is positioned from the signatory block, whose padding box starts under the
    // 2 px line that begins at footer top 550, at card x 48 + 278 + 24 + notice width = 699.
    const top = units('.farmer-id-card-back>footer', 'top') + 2 + units('.farmer-card-signature-image', 'top');
    const height = units('.farmer-card-signature-image', 'height');
    const inset = units('.farmer-card-signature-image', 'left');
    const width = units('.farmer-card-signature-image', 'width');
    assert.equal(units('.farmer-card-signatory', 'width'), 264);
    assert.match(rule('.farmer-card-signature-image'), /object-fit:contain;object-position:center bottom;mix-blend-mode:multiply/);
    // Export: the same box, fitted whole, resting on its bottom edge, multiplied into the card.
    const draw = blade.slice(blade.indexOf('    function signatureImage('), blade.indexOf('    // Classification pills'));
    assert.match(draw, new RegExp(`x: left \\+ ${inset}, y: ${top}, width: right - left - ${2 * inset}, height: ${height} `));
    assert.equal(width, 963 - 699 - 2 * inset);
    assert.match(draw, /Math\.min\(box\.width \/ image\.naturalWidth, box\.height \/ image\.naturalHeight\)/);
    assert.match(draw, /box\.x \+ \(box\.width - width\) \/ 2, box\.y \+ box\.height - height/);
    assert.match(draw, /globalCompositeOperation = 'multiply'/);
    assert.match(blade, /if \(signature\) signatureImage\(ctx, signature, 699, 963\);/);
    // The box ends above the help text's last line and never prints without its image.
    assert.ok(top >= 500 && top + height <= 560);
    assert.match(blade, /cardData\.signatory\?\.signature && !signature\) throw new Error/);
});

test('the issuing office logo sits in the same tile on the back of the page card and the PNG export', () => {
    const [left, top, size] = [units('.farmer-card-issuer-seal', 'left'), units('.farmer-card-issuer-seal', 'top'), units('.farmer-card-issuer-seal', 'width')];
    const image = units('.farmer-card-issuer-seal img', 'width');
    assert.equal(units('.farmer-card-issuer-seal', 'height'), size);
    assert.equal(units('.farmer-card-issuer-seal img', 'height'), image);
    assert.match(rule('.farmer-card-issuer-seal img'), /object-fit:contain;mix-blend-mode:multiply/);
    // Export: the same tile and the logo centred in it, fitted whole and multiplied.
    const inset = (size - image) / 2;
    assert.ok(blade.includes(`roundRect(ctx, ${left}, ${top}, ${size}, ${size}, 14, '#e6bf47');`));
    assert.ok(blade.includes(`drawAgricultureMark(ctx, issuerLogo, ${left + inset}, ${top + inset}, ${image}, ${image});`));
    // The tile stays inside the green band (0-118) and the office text starts to its right, in both.
    assert.ok(top >= 12 && top + size <= 110);
    const text = units('.farmer-card-issuer-header>div', 'left'), width = units('.farmer-card-issuer-header>div', 'width');
    assert.ok(text >= left + size + 12 && text + width <= 578);
    assert.ok(blade.includes(`issuerText(ctx, cardData.issuerSummary, ${text}, 52.4, ${width}, 62, '#ffffff');`));
    assert.ok(blade.includes(`ctx.fillText('Issuing agriculture office', ${text}, 44.4);`));
    // The back never exports without its logo.
    assert.match(blade, /!qrImage \|\| !background \|\| !backArt \|\| !issuerLogo\) throw new Error/);
});
