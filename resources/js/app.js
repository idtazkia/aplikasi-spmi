import './bootstrap';
import 'flowbite';
import Quill from 'quill';
import 'quill/dist/quill.snow.css';

window._quillInstances = {};

document.addEventListener('alpine:init', () => {
    Alpine.data('quillField', (model, placeholder = '', minHeight = '100px') => ({
        editor: null,
        init() {
            this.$refs.editor.style.minHeight = minHeight;
            this.editor = new Quill(this.$refs.editor, {
                theme: 'snow',
                placeholder,
                modules: {
                    toolbar: [
                        ['bold', 'italic', 'underline'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['clean']
                    ]
                }
            });
            const initial = this.$wire[model];
            if (initial) this.editor.clipboard.dangerouslyPasteHTML(initial);
            window._quillInstances[model] = this.editor;
        },
        destroy() {
            delete window._quillInstances[model];
            this.editor = null;
        }
    }));
});
