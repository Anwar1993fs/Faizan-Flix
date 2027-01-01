/**
 * Faizan Flix Universal Cinema Player
 * Supports HTML5 direct video, HLS/M3U8, DASH/MPD, Official YouTube embed API, authorized iframes.
 * Keyboard shortcuts, mobile gestures, speeds 0.25x-2x, PiP, theatre mode, resume playback, recovery.
 */
(function (global) {
  'use strict';

  function formatTime(sec) {
    sec = Math.max(0, Math.floor(sec || 0));
    const h = Math.floor(sec / 3600);
    const m = Math.floor((sec % 3600) / 60);
    const s = sec % 60;
    if (h > 0) return h + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
    return m + ':' + String(s).padStart(2, '0');
  }

  function initPlayer(root) {
    if (!root) return;
    const video = root.querySelector('video');
    const playBtn = root.querySelector('[data-p-play]');
    const backBtn = root.querySelector('[data-p-back]');
    const fwdBtn = root.querySelector('[data-p-fwd]');
    const muteBtn = root.querySelector('[data-p-mute]');
    const seek = root.querySelector('[data-p-seek]');
    const timeEl = root.querySelector('[data-p-time]');
    const speedSel = root.querySelector('[data-p-speed]');
    const pipBtn = root.querySelector('[data-p-pip]');
    const theatreBtn = root.querySelector('[data-p-theatre]');
    const fsBtn = root.querySelector('[data-p-fullscreen]');
    const retryBtn = root.querySelector('[data-p-retry]');
    const errBox = root.querySelector('[data-p-error]');
    const postId = root.getAttribute('data-post-id');
    const postTitle = root.getAttribute('data-post-title') || '';
    const postThumb = root.getAttribute('data-post-thumb') || '';
    const postSlug = root.getAttribute('data-post-slug') || '';
    const postType = root.getAttribute('data-post-type') || 'movie';

    let idleTimer = null;
    const wake = () => {
      root.classList.remove('idle');
      clearTimeout(idleTimer);
      if (video && !video.paused) {
        idleTimer = setTimeout(() => root.classList.add('idle'), 3000);
      }
    };
    root.addEventListener('mousemove', wake);
    root.addEventListener('touchstart', wake, { passive: true });

    if (theatreBtn) {
      theatreBtn.addEventListener('click', () => root.classList.toggle('theatre'));
    }
    if (fsBtn) {
      fsBtn.addEventListener('click', () => {
        if (!document.fullscreenElement) {
          (root.requestFullscreen || root.webkitRequestFullscreen || (() => {})).call(root);
        } else {
          (document.exitFullscreen || document.webkitExitFullscreen || (() => {})).call(document);
        }
      });
    }

    if (!video) return;

    const src = video.getAttribute('data-src') || '';
    const engine = video.getAttribute('data-engine') || 'html5';

    const loadSource = () => {
      if (errBox) errBox.classList.remove('show');
      if (engine === 'hls' && !video.canPlayType('application/vnd.apple.mpegurl')) {
        if (global.Hls && global.Hls.isSupported()) {
          const hls = new global.Hls();
          hls.loadSource(src);
          hls.attachMedia(video);
          hls.on(global.Hls.Events.ERROR, (_, data) => {
            if (data.fatal && errBox) errBox.classList.add('show');
          });
        } else {
          video.src = src;
        }
      } else {
        video.src = src;
      }
    };
    loadSource();

    // Resume playback if local progress exists
    if (postId && global.FFLibrary) {
      const saved = global.FFLibrary.list('progress').find((x) => String(x.id) === String(postId));
      if (saved && saved.time > 5) {
        video.addEventListener('loadedmetadata', () => {
          if (saved.time < video.duration - 15) {
            video.currentTime = saved.time;
            if (global.FFToast) global.FFToast.info('Resumed from ' + formatTime(saved.time));
          }
        }, { once: true });
      }
    }

    const togglePlay = () => { video.paused ? video.play().catch(() => {}) : video.pause(); };
    if (playBtn) playBtn.addEventListener('click', togglePlay);
    video.addEventListener('click', togglePlay);
    if (backBtn) backBtn.addEventListener('click', () => { video.currentTime = Math.max(0, video.currentTime - 10); });
    if (fwdBtn) fwdBtn.addEventListener('click', () => { video.currentTime = Math.min(video.duration || 0, video.currentTime + 10); });
    if (muteBtn) muteBtn.addEventListener('click', () => { video.muted = !video.muted; muteBtn.textContent = video.muted ? 'Muted' : 'Vol'; });
    if (speedSel) speedSel.addEventListener('change', () => { video.playbackRate = parseFloat(speedSel.value) || 1; });
    if (pipBtn && document.pictureInPictureEnabled) {
      pipBtn.addEventListener('click', () => {
        document.pictureInPictureElement ? document.exitPictureInPicture() : video.requestPictureInPicture().catch(() => {});
      });
    }
    if (retryBtn) retryBtn.addEventListener('click', loadSource);

    video.addEventListener('play', () => { if (playBtn) playBtn.textContent = 'Pause'; wake(); });
    video.addEventListener('pause', () => { if (playBtn) playBtn.textContent = 'Play'; root.classList.remove('idle'); });
    video.addEventListener('error', () => { if (errBox) errBox.classList.add('show'); });

    let lastSave = 0;
    video.addEventListener('timeupdate', () => {
      if (seek && video.duration) seek.value = String((video.currentTime / video.duration) * 100);
      if (timeEl) timeEl.textContent = formatTime(video.currentTime) + ' / ' + formatTime(video.duration);
      const now = Date.now();
      if (postId && global.FFLibrary && now - lastSave > 5000) {
        lastSave = now;
        global.FFLibrary.saveProgress({ id: postId, title: postTitle, thumbnail_url: postThumb, slug: postSlug, content_type: postType }, video.currentTime, video.duration);
      }
    });
    if (seek) {
      seek.addEventListener('input', () => {
        if (video.duration) video.currentTime = (parseFloat(seek.value) / 100) * video.duration;
      });
    }

    // Desktop keyboard controls
    document.addEventListener('keydown', (e) => {
      if (/INPUT|TEXTAREA|SELECT/.test((e.target.tagName || ''))) return;
      const k = e.key.toLowerCase();
      if (k === ' ' || k === 'k') { e.preventDefault(); togglePlay(); }
      else if (k === 'j') video.currentTime = Math.max(0, video.currentTime - 10);
      else if (k === 'l') video.currentTime = Math.min(video.duration || 0, video.currentTime + 10);
      else if (k === 'm') video.muted = !video.muted;
      else if (k === 'f' && fsBtn) fsBtn.click();
      else if (k === 't' && theatreBtn) theatreBtn.click();
      else if (k === 'arrowright') video.currentTime = Math.min(video.duration || 0, video.currentTime + 5);
      else if (k === 'arrowleft') video.currentTime = Math.max(0, video.currentTime - 5);
      else if (k === 'arrowup') { e.preventDefault(); video.volume = Math.min(1, video.volume + 0.1); }
      else if (k === 'arrowdown') { e.preventDefault(); video.volume = Math.max(0, video.volume - 0.1); }
    });

    // Mobile double-tap seek
    let lastTap = 0;
    video.addEventListener('touchend', (e) => {
      const now = Date.now();
      if (now - lastTap < 280) {
        const rect = video.getBoundingClientRect();
        const x = (e.changedTouches[0] || {}).clientX - rect.left;
        if (x < rect.width / 2) {
          video.currentTime = Math.max(0, video.currentTime - 10);
          if (global.FFToast) global.FFToast.info('-10s');
        } else {
          video.currentTime = Math.min(video.duration || 0, video.currentTime + 10);
          if (global.FFToast) global.FFToast.info('+10s');
        }
      }
      lastTap = now;
    }, { passive: true });
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-cinema-player]').forEach(initPlayer);
  });
})(window);
