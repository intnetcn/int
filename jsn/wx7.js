/*!
 * wx7.js - home page 7-day weather strip (no dependency, pure front-end)
 *  - city name : api.vore.top (Chinese, by visitor IP)
 *  - location  : ipwho.is  (lat/lon for visitor IP, cached 12h in localStorage)
 *  - forecast  : api.open-meteo.com (7 days, max/min temp + WMO weather code)
 *  - any failure -> the whole block hides itself, the rest of the page is untouched
 *  All non-ASCII text is written as \u escapes so this file works on both
 *  GBK and UTF-8 pages.
 */
(function () {
    "use strict";

    var box = document.getElementById("wx7");
    if (!box) { return; }

    var listEl = box.querySelector(".wx7-list");
    var cityEl = box.querySelector(".wx7-city");
    if (!listEl) { return; }

    var GEO_KEY = "wx7_geo_v2";
    var GEO_TTL = 12 * 3600 * 1000;
    var FALLBACK = { lat: 36.1941, lon: 117.0878, city: "\u6cf0\u5b89" };

    var WEEK = ["\u5468\u65e5", "\u5468\u4e00", "\u5468\u4e8c", "\u5468\u4e09", "\u5468\u56db", "\u5468\u4e94", "\u5468\u516d"];

    /* WMO weather code -> [text, icon key] */
    var WMO = {
        0:  ["\u6674", "sun"],
        1:  ["\u6674\u95f4\u591a\u4e91", "partly"],
        2:  ["\u591a\u4e91", "partly"],
        3:  ["\u9634", "cloud"],
        45: ["\u96fe", "fog"],
        48: ["\u96fe", "fog"],
        51: ["\u5c0f\u96e8", "rain"],
        53: ["\u5c0f\u96e8", "rain"],
        55: ["\u4e2d\u96e8", "rain"],
        56: ["\u51bb\u96e8", "rain"],
        57: ["\u51bb\u96e8", "rain"],
        61: ["\u5c0f\u96e8", "rain"],
        63: ["\u4e2d\u96e8", "rain"],
        65: ["\u5927\u96e8", "heavy"],
        66: ["\u51bb\u96e8", "rain"],
        67: ["\u51bb\u96e8", "rain"],
        71: ["\u5c0f\u96ea", "snow"],
        73: ["\u4e2d\u96ea", "snow"],
        75: ["\u5927\u96ea", "snow"],
        77: ["\u96ea\u7c92", "snow"],
        80: ["\u9635\u96e8", "rain"],
        81: ["\u9635\u96e8", "rain"],
        82: ["\u5f3a\u9635\u96e8", "heavy"],
        85: ["\u9635\u96ea", "snow"],
        86: ["\u9635\u96ea", "snow"],
        95: ["\u96f7\u9635\u96e8", "thunder"],
        96: ["\u96f7\u9635\u96e8", "thunder"],
        99: ["\u96f7\u66b4", "thunder"]
    };

    var SVG = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">';
    var CLOUD = '<path d="M6.8 18.2h10.6a3.3 3.3 0 0 0 .4-6.6 5.1 5.1 0 0 0-9.9-1.5A3.7 3.7 0 0 0 6.8 18.2z" fill="#c2d1d6"/>';
    var ICON = {
        sun: SVG + '<circle cx="12" cy="12" r="4.3" fill="#f6b93b"/><g stroke="#f6b93b" stroke-width="1.5" stroke-linecap="round"><path d="M12 3.3v2M12 18.7v2M3.3 12h2M18.7 12h2M5.7 5.7l1.4 1.4M16.9 16.9l1.4 1.4M18.3 5.7l-1.4 1.4M7.1 16.9l-1.4 1.4"/></g></svg>',
        partly: SVG + '<circle cx="9.2" cy="9.2" r="3.4" fill="#f6b93b"/><g stroke="#f6b93b" stroke-width="1.4" stroke-linecap="round"><path d="M9.2 2.9v1.6M2.9 9.2h1.6M4.8 4.8l1.1 1.1M13.6 4.8l-1.1 1.1"/></g><path d="M8.4 19.7h9.5a3.1 3.1 0 0 0 .4-6.2 4.8 4.8 0 0 0-9.3-1.4 3.6 3.6 0 0 0-.6 7.6z" fill="#c2d1d6"/></svg>',
        cloud: SVG + CLOUD + '</svg>',
        fog: SVG + CLOUD + '<g stroke="#b9c8cd" stroke-width="1.7" stroke-linecap="round"><path d="M6.4 20.9h11.2M8.6 23.2h6.8"/></g></svg>',
        rain: SVG + CLOUD + '<g stroke="#5aa9dd" stroke-width="1.7" stroke-linecap="round"><path d="M9 19.8l-.9 2.2M12.4 19.8l-.9 2.2M15.8 19.8l-.9 2.2"/></g></svg>',
        heavy: SVG + CLOUD + '<g stroke="#3d8fc7" stroke-width="2" stroke-linecap="round"><path d="M8.3 19.6l-1.2 2.6M12.2 19.6l-1.2 2.6M16.1 19.6l-1.2 2.6"/></g></svg>',
        snow: SVG + CLOUD + '<g fill="#8cc6e4"><circle cx="9.2" cy="21" r="1.05"/><circle cx="12.4" cy="22.4" r="1.05"/><circle cx="15.6" cy="21" r="1.05"/></g></svg>',
        thunder: SVG + CLOUD + '<path d="M12.9 18.4l-2.7 3.7h1.7l-.8 2.5 3-3.9h-1.8l.6-2.3z" fill="#f2b01e"/></svg>'
    };

    function ajax(url, ms, cb) {
        var done = false;
        function finish(v) {
            if (done) { return; }
            done = true;
            cb(v);
        }
        var ctrl = null;
        try { if (window.AbortController) { ctrl = new AbortController(); } } catch (e) { ctrl = null; }
        var tid = setTimeout(function () {
            if (ctrl) { try { ctrl.abort(); } catch (e1) {} }
            finish(null);
        }, ms);
        var opt = { cache: "no-store", credentials: "omit" };
        if (ctrl) { opt.signal = ctrl.signal; }
        try {
            fetch(url, opt).then(function (r) {
                return r && r.ok ? r.json() : null;
            }).then(function (j) {
                clearTimeout(tid);
                finish(j);
            })["catch"](function () {
                clearTimeout(tid);
                finish(null);
            });
        } catch (e2) {
            clearTimeout(tid);
            finish(null);
        }
    }

    function dayLabel(iso, i) {
        if (i === 0) { return "\u4eca\u5929"; }
        if (i === 1) { return "\u660e\u5929"; }
        if (i === 2) { return "\u540e\u5929"; }
        var p = String(iso).split("-");
        var dt = new Date(+p[0], (+p[1]) - 1, +p[2]);
        return WEEK[dt.getDay()] || "";
    }

    function fail() {
        var host = box.parentNode;
        if (host && host.id === "weathermain") { host.style.display = "none"; }
        else { box.style.display = "none"; }
    }

    function render(geo, d) {
        if (cityEl) { cityEl.textContent = geo.city || FALLBACK.city; }
        var n = d.time.length > 7 ? 7 : d.time.length;
        var html = "";
        for (var i = 0; i < n; i++) {
            var code = d.weather_code[i];
            var m = WMO[code] || ["\u591a\u4e91", "cloud"];
            var tmax = Math.round(d.temperature_2m_max[i]);
            var tmin = Math.round(d.temperature_2m_min[i]);
            html += '<li' + (i === 0 ? ' class="on"' : '') +
                ' title="' + d.time[i] + ' ' + m[0] + ' ' + tmin + '~' + tmax + '\u00b0">' +
                '<span class="wx7-d">' + dayLabel(d.time[i], i) + '</span>' +
                '<span class="wx7-i">' + ICON[m[1]] + '</span>' +
                '<span class="wx7-w">' + m[0] + '</span>' +
                '<span class="wx7-t"><b>' + tmax + '\u00b0</b>/' + tmin + '\u00b0</span>' +
                '</li>';
        }
        listEl.innerHTML = html;
    }

    function loadForecast(geo) {
        var u = "https://api.open-meteo.com/v1/forecast?latitude=" + geo.lat.toFixed(3) +
            "&longitude=" + geo.lon.toFixed(3) +
            "&daily=weather_code,temperature_2m_max,temperature_2m_min" +
            "&timezone=Asia%2FShanghai&forecast_days=7";
        ajax(u, 9000, function (j) {
            if (!j || !j.daily || !j.daily.time || !j.daily.time.length || !j.daily.temperature_2m_max) {
                fail();
                return;
            }
            try { render(geo, j.daily); } catch (e) { fail(); }
        });
    }

    function loadGeo(cb) {
        try {
            var raw = localStorage.getItem(GEO_KEY);
            if (raw) {
                var o = JSON.parse(raw);
                if (o && o.lat && o.t && (Date.now() - o.t) < GEO_TTL) { cb(o); return; }
            }
        } catch (e) {}

        var lat = 0, lon = 0, name = "", left = 2;
        function finish() {
            if (--left > 0) { return; }
            var out = {
                lat: lat || FALLBACK.lat,
                lon: lon || FALLBACK.lon,
                city: name || FALLBACK.city,
                t: Date.now()
            };
            if (lat) {
                try { localStorage.setItem(GEO_KEY, JSON.stringify(out)); } catch (e1) {}
            }
            cb(out);
        }
        ajax("https://ipwho.is/", 6000, function (j) {
            if (j && j.success !== false && j.latitude && j.longitude) { lat = j.latitude; lon = j.longitude; }
            finish();
        });
        ajax("https://api.vore.top/api/IPdata", 6000, function (j) {
            if (j && j.code === 200 && j.ado && j.ado.c) { name = j.ado.c; }
            finish();
        });
    }

    try {
        loadGeo(loadForecast);
    } catch (e) {
        fail();
    }
})();
