const { spawn } = require('node:child_process')
const fs = require('node:fs')
const http = require('node:http')
const net = require('node:net')
const path = require('node:path')

// A fixed port keeps the same address on every start, so the browser data
const PORTS = [47815, 47816, 47817]

function portIsFree(port) {
  return new Promise((resolve) => {
    const probe = net.createServer()
    probe.once('error', () => resolve(false))
    probe.once('listening', () => probe.close(() => resolve(true)))
    probe.listen(port, '127.0.0.1')
  })
}

async function pickPort(ports = PORTS) {
  for (const port of ports) {
    if (await portIsFree(port)) return port
  }
  throw new Error(`Ports ${ports.join(', ')} are all in use. Close the other program using them and open IEP Planner again.`)
}

function answers(url) {
  return new Promise((resolve) => {
    const req = http.get(url, (res) => {
      res.resume()
      resolve(res.statusCode === 200)
    })
    req.on('error', () => resolve(false))
    req.setTimeout(1000, () => req.destroy())
  })
}

async function waitFor(url, timeoutMs = 15000) {
  const until = Date.now() + timeoutMs
  while (Date.now() < until) {
    if (await answers(url)) return
    await new Promise((r) => setTimeout(r, 200))
  }
  throw new Error('The planner did not start in time.')
}

async function startServer({ php, apiDir, dataDir, ports }) {
  const sessions = path.join(dataDir, 'sessions')
  fs.mkdirSync(sessions, { recursive: true })
  const dbFile = path.join(dataDir, 'iep-planner.sqlite')
  const env = {
    ...process.env,
    IEP_DB_DSN: 'sqlite:' + dbFile,
    IEP_SECURE_COOKIE: 'false',
    IEP_ALLOW_REGISTRATION: 'true',
    IEP_DEMO_LOGIN: 'true',
  }
  const phpArgs = []
  // The bundled PHP keeps its php.ini and extensions next to it. Name both,
  const phpDir = path.dirname(php)
  if (fs.existsSync(path.join(phpDir, 'php.ini'))) phpArgs.push('-c', path.join(phpDir, 'php.ini'))
  if (fs.existsSync(path.join(phpDir, 'ext'))) phpArgs.push('-d', 'extension_dir=' + path.join(phpDir, 'ext'))
  phpArgs.push('-d', 'session.save_path=' + sessions, '-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_log=')

  if (!fs.existsSync(dbFile)) {
    await run(php, [...phpArgs, path.join(apiDir, 'bin', 'seed.php')], env)
  }

  const port = await pickPort(ports)
  const publicDir = path.join(apiDir, 'public')
  const child = spawn(php, [...phpArgs, '-S', `127.0.0.1:${port}`, '-t', publicDir, path.join(publicDir, 'router.php')], {
    env,
    windowsHide: true,
    stdio: 'ignore',
  })
  const exited = new Promise((_, reject) => child.once('exit', (code) => reject(new Error(`The planner's server stopped (code ${code}).`))))
  const url = `http://127.0.0.1:${port}`
  await Promise.race([waitFor(url + '/api/auth/me'), exited])
  return { url, port, stop: () => child.kill() }
}

function run(cmd, args, env) {
  return new Promise((resolve, reject) => {
    const child = spawn(cmd, args, { env, windowsHide: true, stdio: ['ignore', 'pipe', 'pipe'] })
    let output = ''
    const keep = (chunk) => { output = (output + chunk).slice(-2000) }
    child.stdout.on('data', keep)
    child.stderr.on('data', keep)
    child.once('error', reject)
    child.once('exit', (code) => {
      if (code === 0) return resolve()
      reject(new Error(`${path.basename(args.at(-1))} failed (code ${code}). ${output.trim()}`.trim()))
    })
  })
}

module.exports = { startServer, pickPort, PORTS }
