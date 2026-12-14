import ts from 'typescript-eslint'
import vue from 'eslint-plugin-vue'
export default [
  ...ts.configs.recommended,
  ...vue.configs['flat/essential'],
  {
    files: ['**/*.vue'],
    languageOptions: { parserOptions: { parser: ts.parser } },
    rules: {
      'vue/multi-word-component-names': 'off',
      'vue/no-restricted-syntax': [
        'error',
        {
          selector: "VElement[name='select']",
          message: 'Dùng VSelect của Vuetify 3.',
        },
        {
          selector: "VElement[name='input'] > VStartTag > VAttribute[directive=false][key.name='type'][value.value='date']",
          message: 'Dùng DateField với VDatePicker của Vuetify 3.',
        },
      ],
    },
  },
]
