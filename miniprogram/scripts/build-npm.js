/**
 * 将 package.json 依赖中带 miniprogram 字段的包同步到 miniprogram/miniprogram_npm
 * （微信开发者工具「构建 npm」的等价脚本，便于 CLI 环境使用）
 */
const fs = require('fs')
const path = require('path')

const root = path.join(__dirname, '..')
const pkg = require(path.join(root, 'package.json'))
const distRoot = path.join(root, 'miniprogram', 'miniprogram_npm')

function copyDir(src, dest) {
  fs.mkdirSync(dest, { recursive: true })
  for (const entry of fs.readdirSync(src, { withFileTypes: true })) {
    const from = path.join(src, entry.name)
    const to = path.join(dest, entry.name)
    if (entry.isDirectory()) copyDir(from, to)
    else fs.copyFileSync(from, to)
  }
}

function rimraf(dir) {
  if (!fs.existsSync(dir)) return
  fs.rmSync(dir, { recursive: true, force: true })
}

const deps = { ...pkg.dependencies, ...pkg.devDependencies }
let built = 0

for (const name of Object.keys(deps || {})) {
  const pkgDir = path.join(root, 'node_modules', ...name.split('/'))
  const pkgJsonPath = path.join(pkgDir, 'package.json')
  if (!fs.existsSync(pkgJsonPath)) continue

  const meta = JSON.parse(fs.readFileSync(pkgJsonPath, 'utf8'))
  if (!meta.miniprogram) continue

  const src = path.join(pkgDir, meta.miniprogram)
  if (!fs.existsSync(src)) {
    console.warn(`[skip] ${name}: miniprogram path missing -> ${meta.miniprogram}`)
    continue
  }

  const out = path.join(distRoot, name)
  rimraf(out)
  copyDir(src, out)
  fs.writeFileSync(
    path.join(out, 'package.json'),
    JSON.stringify(
      {
        name: meta.name,
        version: meta.version,
        main: meta.main || 'index.js',
        miniprogram: '.',
      },
      null,
      2,
    ),
  )
  console.log(`[ok] ${name}@${meta.version} -> miniprogram/miniprogram_npm/${name}`)
  built += 1
}

if (!built) {
  console.error('No miniprogram packages found. Run npm install first.')
  process.exit(1)
}

console.log(`Done. Built ${built} package(s).`)
