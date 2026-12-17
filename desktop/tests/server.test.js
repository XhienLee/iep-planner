const test = require('node:test')
const assert = require('node:assert')
const fs = require('node:fs')
const os = require('node:os')
const path = require('node:path')
const { startServer, pickPort } = require('../server.js')

const apiDir = path.join(__dirname, '..', '..', 'api')

test('the server starts, makes the demo account, and answers', async () => {
  const dataDir = fs.mkdtempSync(path.join(os.tmpdir(), 'iep-desktop-'))
  const server = await startServer({ php: process.env.IEP_PHP || 'php', apiDir, dataDir, ports: [47915, 47916] })
  try {
    assert.match(server.url, /^http:\/\/127\.0\.0\.1:4791[56]$/)
    assert.ok(fs.existsSync(path.join(dataDir, 'iep-planner.sqlite')), 'database made in the data folder')

    const me = await (await fetch(server.url + '/api/auth/me')).json()
    assert.strictEqual(me.teacher, null)
    assert.strictEqual(me.demoLogin, true)

    const demo = await fetch(server.url + '/api/auth/demo', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': me.csrf, Cookie: '' },
    })
    assert.notStrictEqual(demo.status, 404, 'the demo account was seeded')
  } finally {
    server.stop()
    fs.rmSync(dataDir, { recursive: true, force: true })
  }
})

test('a busy port is skipped', async () => {
  const net = require('node:net')
  const blocker = net.createServer().listen(47925, '127.0.0.1')
  await new Promise((r) => blocker.once('listening', r))
  try {
    assert.strictEqual(await pickPort([47925, 47926]), 47926)
  } finally {
    blocker.close()
  }
})
