import {createCategorySymbol} from './category-icons.js';

export function initContributionsPage() {
    document.querySelectorAll('[data-contribution-category]').forEach(slot => {
        slot.replaceChildren(createCategorySymbol({slug: slot.dataset.contributionCategory, name: slot.dataset.categoryName, icon_url: slot.dataset.categoryImage}));
    });
    const sort = document.getElementById('contribution-sort');
    sort?.addEventListener('change', () => sort.form.requestSubmit());
}
