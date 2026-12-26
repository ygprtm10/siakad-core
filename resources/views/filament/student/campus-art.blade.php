<svg class="campus-art" viewBox="0 0 530 270" aria-hidden="true">
    <defs>
        <pattern id="windows" width="30" height="35" patternUnits="userSpaceOnUse">
            <rect width="12" height="22" x="8" y="6" fill="#1a6767"/>
            <path d="M8 6h12v4H8z" fill="#10484f"/>
        </pattern>
        <g id="tree"><ellipse cy="-35" rx="15" ry="39" fill="#0f5155"/><path d="M0 0v-55m0 35l-9-18m9 7l8-14" stroke="#4fa694" stroke-width="2"/></g>
    </defs>
    <circle cx="340" cy="128" r="106" fill="#92ead0" opacity=".22"/>
    <circle cx="340" cy="128" r="82" fill="#ffe6a4"/>
    <path d="M0 250Q80 105 188 153T407 112T570 78V270H0" fill="#4aaf98"/>
    <path d="M0 270Q98 160 244 190T530 111V270" fill="#2b877e"/>
    <path d="M134 54q8-2 13 6q4-10 13-10m28 22q6-3 10 3q3-8 10-8m230-15q7 0 12 6q3-9 10-9" stroke="#e4ffea" stroke-width="2" fill="none"/>
    <path fill="#a3ddd0" d="M90 146h410v105H90z"/>
    <path fill="url(#windows)" d="M90 146h410v97H90z"/>
    <path fill="#14575b" d="M80 136h430v10H80zM90 204h410v5H90z"/>
    <path fill="#e3f5da" d="M205 132h166v119H205z"/>
    <path fill="#185c5b" d="M218 145h140v101H218z"/>
    @foreach ([215,245,276,307,338] as $x)
        <path fill="#fff0ca" d="M{{ $x }} 140h19v7h-3v87h3v8h-19v-8h3v-87h-3z"/>
    @endforeach
    <path fill="#124e59" d="M185 128l102-57 103 57v12H185z"/>
    <path fill="#e3f5da" d="M198 128l89-48 90 48z"/>
    <circle cx="287" cy="109" r="13" fill="#226d69"/>
    <path d="M287 100v10l7 3" stroke="#fff0ca" fill="none" stroke-width="2"/>
    <path fill="#80bcae" d="M195 242h188v8H195zm-10 9h208v8H185z"/>
    <use href="#tree" x="111" y="254"/><use href="#tree" x="147" y="255"/>
    <use href="#tree" x="442" y="253"/><use href="#tree" x="477" y="252"/>
    <path d="M0 270q120-33 287-11q170-25 243-9v20" fill="#0c494d"/>
</svg>
