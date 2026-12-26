import { mediaUpload } from './upload';
import { initCollection } from './collection';
import Alpine from 'alpinejs';
import {
    initAutoSubmitFilters,
    initEnhancedSelects,
} from './enhanced-select';
import { initLibraryPosition } from './library-position';
import { enhanceTagInputs } from './tag-input';

import { initGlass } from './glass';
import { initNavigation } from './navigation';
import { initCinema } from './cinema';
import { initViewer } from './viewer';

document.documentElement.classList.add('js');
document.addEventListener('DOMContentLoaded', () => {
    initCollection();
    initGlass();
    initNavigation();
    initCinema();
    initViewer();
    initEnhancedSelects();
    enhanceTagInputs();
    initAutoSubmitFilters();
    initLibraryPosition();
});


/* 邮箱验证码输入页：重发冷却倒计时 */
Alpine.data('verifyCodeInput', (initialCooldown = 0) => ({
    code: '',
    cooldown: initialCooldown,
    init() {
        if (this.cooldown > 0) this._tick();
    },
    _tick() {
        const timer = setInterval(() => {
            this.cooldown--;
            if (this.cooldown <= 0) { this.cooldown = 0; clearInterval(timer); }
        }, 1000);
    },
}));

Alpine.data('mediaUpload', mediaUpload);

window.Alpine = Alpine;
Alpine.start();
