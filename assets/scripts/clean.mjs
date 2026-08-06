// Removes previous compiled output before a build.
import { rmSync } from 'node:fs';

rmSync('js', { recursive: true, force: true });
rmSync('css', { recursive: true, force: true });
