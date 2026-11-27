// Entry point duy nhất của Vite. Khởi tạo mã dành cho đúng trang.
import 'bootstrap';
import { initExplorePage } from './pages/explore.js';
import { initAuthPage } from './pages/auth.js';
import { initProposalPage } from './pages/proposals.js';
import { initAdminPage } from './pages/admin.js';
import { initSavedPage } from './pages/saved.js';
import { initContributionsPage } from './pages/contributions.js';
import { initAccountPage } from './pages/account.js';

if (document.getElementById('map')) {
    initExplorePage();
}
if (document.body.dataset.page === 'auth') {
    initAuthPage();
}
if (document.body.dataset.page === 'saved') {
    initSavedPage();
}
if (document.body.dataset.page === 'account') {
    initAccountPage();
}
if (document.body.dataset.page === 'contributions') {
    initContributionsPage();
}

if (document.body.dataset.page === 'proposal' || document.body.dataset.page.startsWith('admin')) {
    initAdminPage();
    initProposalPage();
}

