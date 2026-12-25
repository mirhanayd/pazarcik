import '../css/app.css';

import { startBehaviors, type Behavior } from './core/behavior';
import { chartColumns } from './modules/chart';
import {
    characterCounter,
    checkAllGroup,
    choiceGroup,
    confirmAction,
    dependentSelect,
    dialogOpener,
    imagePreview,
    ratingInput,
    revealPanel,
    submitOnce,
} from './modules/forms';
import { favoriteToggle } from './modules/favorite-toggle';
import { filterDrawer, listingFilters, viewModeToggle } from './modules/listing-filters';
import { inboxBadge, inboxPane, inboxThread } from './modules/inbox';
import { listingGallery } from './modules/gallery';
import { contactReveal, shareAction } from './modules/reveal';
import { disclosureGroup, navigationDrawer, panelNavigation, searchSuggest, stickyHeader } from './modules/navigation';
import { liveRegion, orderAlert } from './modules/orders';
import { cartRoot, optionEditor, productFilter } from './modules/store';

const behaviors: readonly Behavior<never>[] = [
    navigationDrawer,
    disclosureGroup,
    panelNavigation,
    stickyHeader,
    searchSuggest,
    listingFilters,
    filterDrawer,
    viewModeToggle,
    listingGallery,
    favoriteToggle,
    contactReveal,
    shareAction,
    inboxThread,
    inboxPane,
    inboxBadge,
    characterCounter,
    dependentSelect,
    imagePreview,
    confirmAction,
    ratingInput,
    revealPanel,
    submitOnce,
    choiceGroup,
    checkAllGroup,
    dialogOpener,
    cartRoot,
    productFilter,
    optionEditor,
    orderAlert,
    liveRegion,
    chartColumns,
];

function boot(): void {
    startBehaviors(behaviors);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}

document.addEventListener('livewire:navigated', boot);

if ('serviceWorker' in navigator && window.location.protocol === 'https:') {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => undefined);
    });
}
