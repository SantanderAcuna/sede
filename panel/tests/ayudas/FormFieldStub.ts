import { defineComponent, h } from 'vue'

/** Sustituto de `FormField` para las pruebas de vistas con formulario: un `label` y un `input` nativos. */
export const FormFieldStub = defineComponent({
  name: 'FormField',
  props: {
    label: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    modelValue: { type: String, default: '' },
    type: { type: String, default: 'text' },
    autocomplete: { type: String, default: '' },
    required: { type: Boolean, default: false },
  },
  emits: ['update:modelValue'],
  render() {
    return h('div', { class: 'form-field' }, [
      this.label ? h('label', {}, this.label) : null,
      h('input', {
        type: this.type,
        value: this.modelValue,
        autocomplete: this.autocomplete === '' ? undefined : this.autocomplete,
        required: this.required,
        onInput: (e: Event) => this.$emit('update:modelValue', (e.target as HTMLInputElement).value),
      }),
    ])
  },
})
