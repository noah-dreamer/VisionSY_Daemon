// Multi-selection is a queue of ordinary, independently authorized uploads.
// Keep the existing native form submission for a single file.
export function mediaUpload() {
    return {
        dragging: false, submitting: false, fileName: '', fileSize: '',
        queue: [], notice: '', stopRequested: false,
        setFile(files) {
            if (!files?.length || this.submitting) return;
            const input = this.$refs.input;
            if (input.files !== files) {
                const transfer = new DataTransfer();
                for (const file of files) transfer.items.add(file);
                input.files = transfer.files;
            }
            const title = this.$root.querySelector('#title');
            title.disabled = files.length > 1;
            this.queue = title.disabled ? Array.from(files, file => ({
                file, title: file.name.replace(/\.[^.]+$/, '').slice(0,120) || file.name.slice(0,120),
                message: '', url: '',
            })) : [];
            this.fileName = title.disabled ? `已选 ${files.length} 个文件` : files[0].name;
            const total = Array.from(files).reduce((sum, f) => sum + f.size, 0);
            this.fileSize = total >= 1048576 ? (total / 1048576).toFixed(1) + ' MB' : Math.ceil(total / 1024) + ' KB';
            this.notice = '';
        },
        async submitFiles(event) {
            if (this.submitting) { event.preventDefault(); return; }
            if (!this.queue.length) { this.submitting = true; return; }
            event.preventDefault();
            const form = event.currentTarget;
            const data = new FormData(form);
            this.submitting = true;
            this.stopRequested = false;
            try {
                for (const [index, item] of this.queue.entries()) {
                    if (this.stopRequested) break;
                    if (item.url) continue;
                    this.notice = `正在上传 ${index + 1} / ${this.queue.length}`;
                    item.message = '正在上传';
                    data.set('file', item.file);
                    data.set('title', item.title);
                    try {
                        const response = await fetch(form.action, {
                            method:'POST', body:data, mode:'same-origin', headers:{Accept:'application/json'},
                        });
                        if (response.status === 422) {
                            item.message = (await response.json()).message;
                        } else if (response.ok && response.redirected && /\/media\/\d+$/.test(new URL(response.url).pathname)) {
                            item.url = response.url;
                            item.message = '已上传';
                            await response.body?.cancel();
                        } else if (response.status === 429) {
                            item.message = '达到上传频率限制，请稍后继续';
                            break;
                        } else if (response.status === 401 || response.status === 419) {
                            item.message = '登录已过期，请重新登录';
                            break;
                        } else {
                            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                            item.message = page.querySelector('.form-error')?.textContent.trim() || '未完成，请检查文件和图库权限';
                        }
                    } catch {
                        item.message = '网络中断，请先检查素材是否已入库';
                        break;
                    }
                }
            } finally {
                this.submitting = false;
                const count = this.queue.filter(item => item.url).length;
                this.notice = `已上传 ${count} / ${this.queue.length}` + (count === this.queue.length ? '，可点击标题查看。' : '，再次提交只处理未成功的文件。');
            }
        },
    };
}
