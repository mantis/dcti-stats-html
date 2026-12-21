const { copyFileSync, mkdirSync } = require('node:fs');
const { dirname, join } = require('node:path');

const dist = dirname(require.resolve('uplot'));
const output = join(__dirname, '..', 'js');
mkdirSync(output, { recursive: true });
copyFileSync(join(dist, 'uPlot.iife.min.js'), join(output, 'uPlot.iife.min.js'));
copyFileSync(join(dist, '..', 'LICENSE'), join(output, 'uPlot.LICENSE.txt'));
