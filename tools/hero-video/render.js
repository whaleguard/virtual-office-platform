// 사용법: node tools/hero-video/render.js <hero-guide|address|mail> [시각,시각,...]
//   시각 없이 실행하면 assets/video/<이름>.mp4 와 포스터(.jpg)를 만들고, 시각을 주면 그 장면만 /tmp/<이름>-still-*.jpg 로 저장합니다.
//   필요: playwright, ffmpeg, 이 폴더의 PretendardVariable.ttf (npm pretendard 1.3.9, 저장소에는 올리지 않음)
const { chromium } = require('playwright');
const { spawn, execFileSync } = require('child_process');
const path = require('path'), fs = require('fs');
const FPS = 30, root = path.resolve(__dirname, '../..');
// 장면 파일, 장면 크기, 영상 가로 폭, 포스터로 쓸 시각
const CLIPS = {
  'hero-guide': { file: 'scene.html', w: 900, h: 720, out: 1600, poster: 0 },
  address: { file: 'address.html', w: 800, h: 600, out: 1200, poster: 2.4 },
  mail: { file: 'mail.html', w: 900, h: 480, out: 1350, poster: 7 },
};
(async () => {
  const name = process.argv[2], clip = CLIPS[name], stills = process.argv[3];
  if (!clip) { console.error('영상 이름: ' + Object.keys(CLIPS).join(', ')); process.exit(1); }
  const b = await chromium.launch();
  const open = async () => {
    const p = await b.newPage({ viewport: { width: clip.w, height: clip.h }, deviceScaleFactor: clip.out / clip.w });
    await p.goto('file://' + __dirname + '/' + clip.file + '#still');
    await p.evaluate(() => Promise.all([document.fonts.load('800 40px P', '가'), ...[...document.images].map(i => i.decode())]));
    return p;
  };
  const shot = async (p, t) => { await p.evaluate(x => render(x), t); return p.screenshot({ type: 'jpeg', quality: 96 }); };
  if (stills) {
    const p = await open(); let n = 0;
    for (const t of stills.split(',')) fs.writeFileSync(`/tmp/${name}-still-${n++}.jpg`, await shot(p, +t));
    return b.close();
  }
  const pages = await Promise.all([open(), open(), open()]);
  const total = Math.round(await pages[0].evaluate(() => DUR) * FPS), out = root + '/assets/video/' + name;
  fs.mkdirSync(path.dirname(out), { recursive: true });
  const ff = spawn('ffmpeg', ['-v', 'error', '-y', '-f', 'image2pipe', '-framerate', FPS, '-c:v', 'mjpeg', '-i', '-',
    '-vf', 'scale=in_range=full:out_range=tv:out_color_matrix=bt709,format=yuv420p', '-c:v', 'libx264', '-preset', 'slow', '-crf', '21',
    '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709', '-movflags', '+faststart', out + '.mp4'], { stdio: ['pipe', 'inherit', 'inherit'] });
  const done = new Promise((ok, no) => ff.on('close', c => c ? no(new Error('ffmpeg ' + c)) : ok()));
  for (let i = 0; i < total; i += pages.length) {
    const fr = await Promise.all(pages.map((p, k) => i + k < total ? shot(p, (i + k) / FPS) : null));
    for (const f of fr) if (f && !ff.stdin.write(f)) await new Promise(r => ff.stdin.once('drain', r));
  }
  ff.stdin.end(); await done; await b.close();
  execFileSync('ffmpeg', ['-v', 'error', '-y', '-ss', String(clip.poster), '-i', out + '.mp4', '-frames:v', '1', '-q:v', '3', out + '.jpg']);
})();
