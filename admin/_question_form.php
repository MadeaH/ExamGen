<form method="POST" action="<?= htmlspecialchars($formAction) ?>" id="questionForm" enctype="multipart/form-data">
    <input type="hidden" name="type" id="typeInput" value="<?= htmlspecialchars($values['type']) ?>">

    <div class="qf-head">
        <h2 class="qf-title"><?= $isEdit ? 'Edit Question' : 'New Question' ?></h2>
        <div class="qf-actions">
            <a href="questions.php" class="btn btn-outline">Back to Question Bank</a>
            <?php if (!$isEdit): ?>
                <button type="submit" name="then" value="another" class="btn btn-outline">Save &amp; Add Another</button>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Save Question' ?></button>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!$isEdit && !empty($_GET['saved'])): ?>
        <div class="alert alert-success">Question saved. You can add another one below.</div>
    <?php endif; ?>

    <div class="qf-grid">
        <div class="qf-main">
            <div class="qf-card">
                <h3>Question Prompt</h3>
                <div class="qf-toolbar">
                    <label class="qf-imgbtn" for="imageInput">🖼 Add image</label>
                    <span class="qf-imgname" id="imageName"></span>
                </div>
                <textarea name="prompt" class="qf-prompt" rows="5" placeholder="Type your question here..." required><?= htmlspecialchars($values['prompt']) ?></textarea>
                <input type="file" id="imageInput" name="image" accept="image/jpeg,image/png,image/webp" hidden>

                <?php if ($isEdit && $values['image_path']): ?>
                    <div class="qf-current-image">
                        <img class="question-image" src="<?= APP_URL ?>/<?= htmlspecialchars($values['image_path']) ?>" alt="" style="max-height:140px;">
                        <label class="qf-check"><input type="checkbox" name="remove_image" value="1"> Remove this image</label>
                    </div>
                <?php endif; ?>

                <div id="typeFields"></div>

                <h3>Explanation (shown after grading, optional)</h3>
                <textarea name="explanation" rows="3" placeholder="Why is this the correct answer?"><?= htmlspecialchars($values['explanation']) ?></textarea>
            </div>
        </div>

        <aside class="qf-side">
            <div class="qf-card">
                <h3>Question Type</h3>
                <div class="type-pills" id="typePills"></div>
            </div>
            <div class="qf-card">
                <h3>Subject</h3>
                <input type="text" name="subject" placeholder="e.g. Biology" value="<?= htmlspecialchars($values['subject']) ?>" required>
                <h3>Topic (optional)</h3>
                <input type="text" name="topic" placeholder="e.g. Cell Structure" value="<?= htmlspecialchars($values['topic']) ?>">
            </div>
        </aside>
    </div>
</form>

<style>
.qf-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; }
.qf-title { font-size: 22px; font-weight: 800; margin: 0; }
.qf-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.qf-actions .btn { padding: 9px 16px; font-size: 13px; }
.qf-grid { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 24px; align-items: start; }
.qf-card { background: #fff; border: 1px solid var(--border); border-radius: var(--radius-md); box-shadow: var(--shadow-card); padding: 22px; margin-bottom: 18px; }
.qf-card h3 { font-size: 15px; font-weight: 700; margin: 0 0 12px; }
.qf-card h3:not(:first-child) { margin-top: 22px; }
.qf-card input[type="text"], .qf-card textarea { width: 100%; padding: 11px 13px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; font-family: inherit; color: var(--text-dark); }
.qf-card input[type="text"]:focus, .qf-card textarea:focus { outline: none; border-color: var(--green); }
.qf-toolbar { display: flex; align-items: center; gap: 12px; padding: 8px 12px; background: var(--bg-soft); border: 1px solid var(--border); border-bottom: none; border-radius: var(--radius-sm) var(--radius-sm) 0 0; }
.qf-imgbtn { font-size: 13px; font-weight: 600; color: var(--green); cursor: pointer; }
.qf-imgname { font-size: 12px; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.qf-prompt { border-radius: 0 0 var(--radius-sm) var(--radius-sm) !important; }
.qf-current-image { margin-top: 12px; }
.qf-check { display: flex; align-items: center; gap: 8px; font-size: 14px; margin-top: 8px; }
.type-pills { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.type-pill { border: 1px solid var(--border); background: #fff; border-radius: 999px; padding: 9px 8px; font-size: 13px; font-weight: 600; font-family: inherit; color: var(--text-dark); cursor: pointer; }
.type-pill.active { background: var(--green); border-color: var(--green); color: #fff; }
.opt-row { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; padding: 6px 10px; background: #fff; border: 1px solid var(--border); border-radius: var(--radius-sm); }
.opt-row.is-correct { background: var(--mint-bg); border-color: #b9e3c8; }
.opt-row input[type="text"] { flex: 1; min-width: 0; border: none; background: transparent; padding: 8px 4px; }
.opt-row input[type="text"]:focus { outline: none; }
.row-label { flex-shrink: 0; }
.badge-letter { display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 50%; background: #e6e8e5; font-size: 13px; font-weight: 700; }
.opt-row.is-correct .badge-letter { background: var(--green); color: #fff; }
.correct-tag { display: none; flex-shrink: 0; padding: 4px 10px; border-radius: 999px; background: var(--mint-icon); color: var(--green-dark); font-size: 12px; font-weight: 600; white-space: nowrap; }
.opt-row.is-correct .correct-tag { display: inline-block; }
.tf-text { flex: 1; font-size: 14px; font-weight: 600; }
.row-del { background: none; border: none; padding: 4px; font-size: 16px; opacity: .55; cursor: pointer; }
.row-del:hover { opacity: 1; }
.row-del:disabled { opacity: .15; cursor: default; }
.add-row { display: block; width: 100%; margin-bottom: 6px; padding: 10px; background: #fff; border: 1px dashed #c9cdc7; border-radius: var(--radius-sm); font-size: 13px; font-weight: 600; font-family: inherit; color: var(--text-body); cursor: pointer; }
.add-row:hover { border-color: var(--green); color: var(--green); }
.qf-hint { margin: -4px 0 12px; font-size: 13px; color: var(--text-muted); }
.pair-head, .pair-row { display: grid; grid-template-columns: 34px minmax(0, 1fr) 30px minmax(0, 1fr) 34px; gap: 10px; align-items: center; margin-bottom: 10px; }
.pair-head { font-size: 13px; font-weight: 600; color: var(--text-body); margin-bottom: 6px; }
.pair-arrow { text-align: center; font-size: 20px; }
.row-num { font-size: 13px; font-weight: 700; color: var(--text-muted); min-width: 34px; }
.mini-row { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.mini-row input[type="text"] { flex: 1; min-width: 0; }
.mini-row select { flex-shrink: 0; width: auto; min-width: 140px; max-width: 45%; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; font-family: inherit; background: #fff; }
@media (max-width: 900px) {
    .qf-grid { grid-template-columns: 1fr; }
    .qf-side { order: -1; }
    .pair-head { display: none; }
    .pair-row { grid-template-columns: 30px minmax(0, 1fr) 22px minmax(0, 1fr) 30px; gap: 6px; }
}
</style>

<script>
const TYPES = [
    ['multiple_choice', 'Multiple Choice'], ['multi_select', 'Multi-Select'], ['true_false', 'True or False'],
    ['fill_blank', 'Fill in the Blank'], ['matching', 'Matching'], ['ordering', 'Ordering'], ['categorization', 'Categorization']
];
const saved = <?= json_encode(['type' => $values['type'], 'options' => $options]) ?>;
const MIN_ROWS = { option: 2, pair: 2, step: 2, blank: 1, category: 2, item: 2 };
const typeInput = document.getElementById('typeInput');
const box = document.getElementById('typeFields');

const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const metaOf = o => { try { return JSON.parse(o.meta || '{}') || {}; } catch (e) { return {}; } };
const trash = '<button type="button" class="row-del" title="Remove">🗑</button>';
const sortBy = (list, key) => list.slice().sort((a, b) => (Number(a[key]) || 0) - (Number(b[key]) || 0));

const rowHtml = {
    option: (label, checked, multi) => `<div class="opt-row" data-kind="option">
        <input type="${multi ? 'checkbox' : 'radio'}" name="option_correct${multi ? '[]' : ''}" value="0" ${checked ? 'checked' : ''}>
        <span class="badge-letter row-label"></span>
        <input type="text" name="option_label[]" placeholder="Answer option" value="${esc(label)}">
        <span class="correct-tag">Correct Answer</span>${trash}</div>`,
    pair: (left, right) => `<div class="pair-row" data-kind="pair">
        <span class="row-num row-label"></span>
        <input type="text" name="match_left[]" placeholder="Column A item" value="${esc(left)}">
        <span class="pair-arrow">→</span>
        <input type="text" name="match_right[]" placeholder="Matching answer" value="${esc(right)}">${trash}</div>`,
    step: label => `<div class="mini-row" data-kind="step"><span class="row-num row-label"></span>
        <input type="text" name="order_item[]" placeholder="Step" value="${esc(label)}">${trash}</div>`,
    blank: label => `<div class="mini-row" data-kind="blank"><span class="row-num row-label"></span>
        <input type="text" name="blank_answer[]" placeholder="Correct answer" value="${esc(label)}">${trash}</div>`,
    category: label => `<div class="mini-row" data-kind="category">
        <input type="text" name="category_name[]" placeholder="Category name" value="${esc(label)}">${trash}</div>`,
    item: (label, pick) => `<div class="mini-row" data-kind="item">
        <input type="text" name="category_item[]" placeholder="Item" value="${esc(label)}">
        <select name="category_item_bucket[]" data-pick="${pick}"></select>${trash}</div>`
};

const section = (title, hint, kind, rows, addLabel) =>
    `<h3>${title}</h3>${hint ? `<p class="qf-hint">${hint}</p>` : ''}<div data-list="${kind}">${rows.join('')}</div>` +
    `<button type="button" class="add-row" data-add="${kind}">${addLabel}</button>`;

function build(type, old) {
    const multi = type === 'multi_select';
    if (type === 'multiple_choice' || multi) {
        const rows = old.length ? old.map(o => rowHtml.option(o.label, o.is_correct == 1, multi))
            : [0, 1, 2, 3].map(i => rowHtml.option('', !multi && i === 0, multi));
        return section('Answer Options', multi ? 'Select every correct answer.' : 'Select the correct answer.', 'option', rows, '+ Add Option');
    }
    if (type === 'true_false') {
        const falseIsCorrect = old.some(o => o.label === 'False' && o.is_correct == 1);
        const row = (value, text, checked) => `<div class="opt-row tf-row"><input type="radio" name="tf_correct" value="${value}" ${checked ? 'checked' : ''}>
            <span class="badge-letter">${text[0]}</span><span class="tf-text">${text}</span><span class="correct-tag">Correct Answer</span></div>`;
        return `<h3>Correct Answer</h3>${row('true', 'True', !falseIsCorrect)}${row('false', 'False', falseIsCorrect)}`;
    }
    if (type === 'fill_blank') {
        const rows = old.length ? sortBy(old, 'sort_order').map(o => rowHtml.blank(o.label)) : [rowHtml.blank('')];
        return section('Blank Answers', 'Write ___ in the question where each blank goes, then list the correct answers in order.', 'blank', rows, '+ Add Blank');
    }
    if (type === 'matching') {
        const lefts = old.filter(o => metaOf(o).side === 'left'), rights = old.filter(o => metaOf(o).side === 'right');
        const rows = lefts.length ? lefts.map((o, i) => rowHtml.pair(o.label, rights[i] ? rights[i].label : '')) : [0, 1, 2, 3].map(() => rowHtml.pair('', ''));
        return `<h3>Matching Pairs</h3><div class="pair-head"><span></span><span>Column A</span><span></span><span>Column B (Correct Answer)</span><span></span></div>` +
            `<div data-list="pair">${rows.join('')}</div><button type="button" class="add-row" data-add="pair">+ Add New Pair</button>`;
    }
    if (type === 'ordering') {
        const rows = old.length ? sortBy(old, 'sort_order').map(o => rowHtml.step(o.label)) : [0, 1, 2, 3].map(() => rowHtml.step(''));
        return section('Correct Order', 'Enter the steps in the correct order. Students will see them shuffled.', 'step', rows, '+ Add Step');
    }
    if (type === 'categorization') {
        const names = [...new Set(old.map(o => metaOf(o).bucket).filter(Boolean))];
        const cats = names.length ? names.map(n => rowHtml.category(n)) : ['', '', ''].map(() => rowHtml.category(''));
        const items = old.length ? old.map(o => rowHtml.item(o.label, Math.max(0, names.indexOf(metaOf(o).bucket)))) : [0, 1, 2, 3].map(() => rowHtml.item('', 0));
        return section('Categories', '', 'category', cats, '+ Add Category') + section('Items', 'Choose the category each item belongs to.', 'item', items, '+ Add Item');
    }
    return '';
}

function refreshBuckets() {
    const names = Array.from(box.querySelectorAll('[data-kind="category"] input')).map((el, i) => el.value.trim() || 'Category ' + (i + 1));
    box.querySelectorAll('[data-kind="item"] select').forEach(select => {
        const pick = Math.min(parseInt(select.dataset.pick, 10) || 0, Math.max(names.length - 1, 0));
        select.dataset.pick = pick;
        select.innerHTML = names.map((n, i) => `<option value="${i}" ${i === pick ? 'selected' : ''}>${esc(n)}</option>`).join('');
    });
}

function renumber() {
    Object.keys(MIN_ROWS).forEach(kind => {
        const rows = box.querySelectorAll(`[data-kind="${kind}"]`);
        rows.forEach((row, i) => {
            const label = row.querySelector('.row-label');
            if (label) label.textContent = kind === 'option' ? String.fromCharCode(65 + i) : '[' + (i + 1) + ']';
            const choice = row.querySelector('input[type="radio"], input[type="checkbox"]');
            if (choice) {
                choice.value = i;
                row.classList.toggle('is-correct', choice.checked);
            }
            row.querySelector('.row-del').disabled = rows.length <= MIN_ROWS[kind];
        });
    });
    box.querySelectorAll('.tf-row').forEach(row => row.classList.toggle('is-correct', row.querySelector('input').checked));
    refreshBuckets();
}

function render(type) {
    typeInput.value = type;
    document.querySelectorAll('.type-pill').forEach(p => p.classList.toggle('active', p.dataset.type === type));
    box.innerHTML = build(type, type === saved.type ? saved.options : []);
    renumber();
}

const pills = document.getElementById('typePills');
pills.innerHTML = TYPES.map(t => `<button type="button" class="type-pill" data-type="${t[0]}">${t[1]}</button>`).join('');
pills.addEventListener('click', e => {
    const pill = e.target.closest('.type-pill');
    if (pill) render(pill.dataset.type);
});

box.addEventListener('click', e => {
    const add = e.target.closest('[data-add]');
    const del = e.target.closest('.row-del');
    if (add) {
        const kind = add.dataset.add;
        const multi = typeInput.value === 'multi_select';
        const html = { option: () => rowHtml.option('', false, multi), pair: () => rowHtml.pair('', ''), step: () => rowHtml.step(''),
            blank: () => rowHtml.blank(''), category: () => rowHtml.category(''), item: () => rowHtml.item('', 0) }[kind]();
        const list = box.querySelector(`[data-list="${kind}"]`);
        list.insertAdjacentHTML('beforeend', html);
        renumber();
        list.lastElementChild.querySelector('input[type="text"]').focus();
    } else if (del && !del.disabled) {
        del.closest('[data-kind]').remove();
        renumber();
    }
});
box.addEventListener('change', e => {
    if (e.target.matches('select')) e.target.dataset.pick = e.target.value;
    renumber();
});
box.addEventListener('input', e => {
    if (e.target.closest('[data-kind="category"]')) refreshBuckets();
});

const imageInput = document.getElementById('imageInput');
imageInput.addEventListener('change', () => {
    const file = imageInput.files[0];
    if (file && file.size > 5 * 1024 * 1024) {
        alert('That image is larger than 5 MB. Please choose a smaller one.');
        imageInput.value = '';
    }
    document.getElementById('imageName').textContent = imageInput.files[0] ? imageInput.files[0].name : '';
});

render(saved.type || 'multiple_choice');
</script>
