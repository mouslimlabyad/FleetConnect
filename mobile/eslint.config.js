// https://docs.expo.dev/guides/using-eslint/
const { defineConfig } = require('eslint/config');
const expoConfig = require('eslint-config-expo/flat');

module.exports = defineConfig([
  expoConfig,
  { ignores: ['dist/*', '.expo/*'] },
  {
    rules: {
      // Written for HTML: a French apostrophe in <Text> is only a letter
      'react/no-unescaped-entities': 'off',
      // Screens load their data in an effect ("charger"), as the Expo docs do. The rule asks for a data library instead
      'react-hooks/set-state-in-effect': 'off',
      // Checked by TypeScript, which knows the enums of expo-notifications
      'import/namespace': 'off',
    },
  },
]);
