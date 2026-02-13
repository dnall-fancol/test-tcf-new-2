var annoCategoriesDefaultParent = 0
var annoCategoriesCurrentParent = annoCategoriesDefaultParent

function resetAnnoCategoriesCurrentParent() {
    annoCategoriesCurrentParent = annoCategoriesDefaultParent;
}

function setAnnoCategoriesCurrentParent(parent_id) {
    annoCategoriesCurrentParent = parent_id;
}

function renderAnnoCategoriesCurrentSelect() {
    let $annoCatLevelWrap = $('#anno_cat_level_wrap')

    if ($annoCatLevelWrap.length) {
        $annoCatLevelWrap.empty()
    }

    let annoCategoriesCurrentSelect = $(`<select id="anno_cat_current_select"/>`)
    annoCategoriesCurrentSelect.append(`<option value=""></option>`)
    let hasChildren = false

    if (annoCategoriesByParent.hasOwnProperty(annoCategoriesCurrentParent)) {
        annoCategoriesByParent[annoCategoriesCurrentParent].forEach(function(annoCat) {
            if (annoCat.name !== 'Normal') {
                annoCategoriesCurrentSelect.append(`<option value="${annoCat.id}">${annoCat.name}</option>`)
                hasChildren = true
            }
        })
    }

    if ($annoCatLevelWrap.length) {
        $annoCatLevelWrap.empty()
        let parentNameDesc = 'Select a category'
        let remove = ``

        if (annoCategoriesCurrentParent) {
            parentNameDesc = getFullNameWithParentPath(annoCategoriesCurrentParent)
            remove = `<span id="remove_select_anno_cat">x</span>`
        }

        $annoCatLevelWrap.append($(`<div><span id="anno_cat_parent_name_desc">${parentNameDesc}</span>${remove}</div>`))

        if (hasChildren) {
            $annoCatLevelWrap.append($('<div/>').append(annoCategoriesCurrentSelect))
            annoCategoriesCurrentSelect.change(onChangeAnnoCategoriesSelect)
        }

        $('#remove_select_anno_cat').click(onRemoveAnnoCategory)
    }
}

function getFullNameWithParentPath(id) {
    let name = ''

    while (id) {
        let nameBuilder = `<span class="anno-cat-name-buid">${annoCategories[id].name}</span>`

        if (name) {
            nameBuilder += `<span class="anno-cat-name-buid">${name}</span>`
        }

        name = nameBuilder
        id = annoCategories[id].parent_id
    }

    return name
}

function onRemoveAnnoCategory() {
    resetAnnoCategoriesCurrentParent()
    renderAnnoCategoriesCurrentSelect()
    show_hide_retouch_vendor(null)
}

function onChangeAnnoCategoriesSelect() {
    let $annoCategoriesCurrentSelect = $(this)
    let selectedCatId = +$annoCategoriesCurrentSelect.val()
    annoCategoriesCurrentParent = selectedCatId
    renderAnnoCategoriesCurrentSelect()

    if (selectedCatId) {
        show_hide_retouch_vendor(annoCategories[selectedCatId])
    } else {
        show_hide_retouch_vendor(null)
    }
}

function show_hide_retouch_vendor(category) {
    let vendor_sel = $('#retouching_vendor_sel_wrap');

    if(category && +category.retouch_required) {
        vendor_sel.show();
    } else {
        vendor_sel.hide();
    }
}