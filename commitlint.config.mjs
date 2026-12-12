export default {
  extends: ['@commitlint/config-conventional'],
  rules: {
    'type-enum': [
      2,
      'always',
      ['feat', 'fix', 'build', 'chore', 'ci', 'docs', 'perf', 'refactor', 'revert', 'style', 'test', 'sec'],
    ],
    'scope-enum': [
      2,
      'always',
      [
        'repo',
        'ci',
        'deps',
        'devops',
        'docs',
        'core',
        'client',
        'providers',
        'authentik',
        'discord',
        'github',
        'gitlab',
        'google',
        'microsoft',
        'steam',
      ],
    ],
    'subject-max-length': [2, 'always', 50],
  },
};
