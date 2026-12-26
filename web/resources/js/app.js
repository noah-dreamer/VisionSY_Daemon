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

/* 媒体库上传页：拖拽选择文件 */
Alpine.data('mediaUpload', () => ({
    dragging: false,
    submitting: false,
    fileName: '',
    fileSize: '',
    setFile(files) {
        if (!files || !files.length) return;
        const file = files[0];
        // 拖拽路径下同步到 <input type=file>
        if (this.$refs.input && this.$refs.input.files !== files) {
            const dt = new DataTransfer();
            dt.items.add(file);
            this.$refs.input.files = dt.files;
        }
        this.fileName = file.name;
        const units = ['B', 'KB', 'MB', 'GB'];
        let size = file.size, u = 0;
        while (size >= 1024 && u < units.length - 1) { size /= 1024; u++; }
        this.fileSize = `${size.toFixed(u === 0 ? 0 : 1)} ${units[u]}`;
    },
}));

window.Alpine = Alpine;
Alpine.start();
