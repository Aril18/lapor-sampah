const icons = {
    leaf: ['M20 4c-9-1-15 2-15 8a6 6 0 0 0 6 6c6 0 9-6 9-14Z', 'M4 21 15 10'],
    arrow: ['M4 12h16m-6-6 6 6-6 6'],
    check: ['M5 12 10 17 20 7'],
};

export default function Icon({ name = 'leaf', className = '' }) {
    return <svg className={`ui-icon ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.65" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true" focusable="false">
        {(icons[name] ?? icons.leaf).map(path => <path key={path} d={path}/>)}
    </svg>;
}
