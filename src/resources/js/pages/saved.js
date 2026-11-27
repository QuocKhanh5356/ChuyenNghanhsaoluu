import {createCategorySymbol} from './category-icons.js';

export function initSavedPage() {
    document.querySelectorAll('[data-saved-category]').forEach(slot => {
        const symbol = createCategorySymbol({slug: slot.dataset.savedCategory, name: slot.dataset.categoryName, icon_url: slot.dataset.categoryImage});
        slot.replaceChildren(symbol);
    });
}
