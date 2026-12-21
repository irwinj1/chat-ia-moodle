// apps/frontend/lint-staged.config.cjs
// eslint-disable-next-line @typescript-eslint/no-require-imports
const path = require("path");

const toRelative = (files) => files.map((f) => path.relative(__dirname, f).replace(/\\/g, "/"));

module.exports = {
  "**/*.{vue,ts,tsx}": (files) => {
    const relFiles = toRelative(files);
    const eslintFiles = relFiles.filter((f) => !f.endsWith("vite.config.ts") && !f.startsWith(".vite/"));
    const cmds = [];
    if (eslintFiles.length) {
      cmds.push(`eslint --fix --no-warn-ignored --max-warnings 0 ${eslintFiles.join(" ")}`);
    }
    if (relFiles.length) {
      cmds.push(`prettier --write ${relFiles.join(" ")}`);
    }
    return cmds;
  },
  "**/*.{js,jsx,cjs,mjs,cts,mts}": (files) => {
    const relFiles = toRelative(files);
    const eslintFiles = relFiles.filter(
      (f) =>
        !f.endsWith(".eslintrc.cjs") &&
        !f.endsWith("lint-staged.config.cjs") &&
        !f.endsWith("eslint.config.js") &&
        !f.startsWith(".vite/"),
    );
    const cmds = [];
    if (eslintFiles.length) {
      cmds.push(`eslint --fix --no-warn-ignored --max-warnings 0 ${eslintFiles.join(" ")}`);
    }
    if (relFiles.length) {
      cmds.push(`prettier --write ${relFiles.join(" ")}`);
    }
    return cmds;
  },
  "**/*.{json,md}": (files) => {
    const relFiles = toRelative(files);
    return relFiles.length ? [`prettier --write ${relFiles.join(" ")}`] : [];
  },
};
