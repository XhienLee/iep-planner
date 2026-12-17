const { app, BrowserWindow, dialog, shell } = require('electron')
const path = require('node:path')
const { startServer } = require('./server.js')

let server = null

if (!app.requestSingleInstanceLock()) {
  app.quit()
}

function apiDir() {
  return app.isPackaged ? path.join(process.resourcesPath, 'api') : path.join(__dirname, '..', 'api')
}

function phpPath() {
  if (process.env.IEP_PHP) return process.env.IEP_PHP
  if (!app.isPackaged) return 'php'
  return path.join(process.resourcesPath, 'php', process.platform === 'win32' ? 'php.exe' : 'php')
}

async function createWindow() {
  server = await startServer({
    php: phpPath(),
    apiDir: apiDir(),
    dataDir: app.getPath('userData'),
  })

  const win = new BrowserWindow({
    width: 1200,
    height: 820,
    minWidth: 380,
    title: 'IEP Planner',
    autoHideMenuBar: true,
    backgroundColor: '#f3f5f4',
    webPreferences: {
      contextIsolation: true,
      nodeIntegration: false,
      sandbox: true,
    },
  })

  const own = (url) => url.startsWith(server.url + '/')
  win.webContents.setWindowOpenHandler(({ url }) => {
    if (own(url)) {
      return { action: 'allow', overrideBrowserWindowOptions: { width: 900, height: 1000, autoHideMenuBar: true } }
    }
    if (/^https?:\/\//.test(url)) shell.openExternal(url)
    return { action: 'deny' }
  })
  win.webContents.on('will-navigate', (event, url) => {
    if (!own(url)) {
      event.preventDefault()
      if (/^https?:\/\//.test(url)) shell.openExternal(url)
    }
  })

  await win.loadURL(server.url + '/learners')
}

app.on('second-instance', () => {
  const [win] = BrowserWindow.getAllWindows()
  if (win) {
    if (win.isMinimized()) win.restore()
    win.focus()
  }
})

app.whenReady().then(async () => {
  try {
    await createWindow()
  } catch (error) {
    dialog.showErrorBox('IEP Planner could not start', error.message)
    app.quit()
  }
})

app.on('window-all-closed', () => app.quit())
app.on('quit', () => server?.stop())
