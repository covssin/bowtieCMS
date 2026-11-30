let instanceCount = 0;

export default {
    _meta: {
        label: 'Textarea',
        info: 'Multi-line text area',
        icon: 'system:assets/icons/text.svg',
        settings: [
            { name: 'rows', type: 'number', opts: { default: 3 } },
            { name: 'placeholder', type: 'text' },
            { name: 'maxlength', type: 'number' },
            { name: 'showCount', type: 'boolean', opts: { default: true } }
        ],
        render(value, field, context) {
            if (typeof value !== 'string') {
                return value ? JSON.stringify(value) : '';
            }
            const clean = App.utils.stripTags(value);
            return context === 'table-cell' && clean.length > 100
                ? App.utils.truncate(clean, 100)
                : clean;
        }
    },

    data() {
        return {
            uid: `field-textarea-${++instanceCount}`,
            val: this.modelValue ?? ''
        };
    },

    props: {
        modelValue: {
            type: String,
            default: ''
        },
        rows: {
            type: Number,
            default: 3
        },
        placeholder: {
            type: String,
            default: ''
        },
        maxlength: {
            type: Number
        },
        showCount: {
            type: Boolean,
            default: false
        },
        readonly: {
            type: Boolean,
            default: false
        }
    },

    watch: {
        modelValue(next) {
            this.val = next ?? '';
        }
    },

    methods: {
        update() {
            this.$emit('update:modelValue', this.val);
        }
    },

    template: /*html*/`
        <div field="textarea">
            <textarea
                class="kiss-textarea kiss-input kiss-width-1-1"
                v-model="val"
                @input="update"
                :rows="rows || 3"
                :placeholder="placeholder"
                :maxlength="maxlength"
                :readonly="readonly"
                style="min-height: 76px; resize: vertical;"
            ></textarea>
            <div v-if="showCount && maxlength" class="kiss-size-xsmall kiss-color-muted kiss-margin-xsmall-top">
                {{ (val || '').length }} / {{ maxlength }}
            </div>
        </div>
    `
};
