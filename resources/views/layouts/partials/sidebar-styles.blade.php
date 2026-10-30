.sidebar {
    --font-2xs: clamp(12px, .72rem + .1vw, 13px);
    --font-xs: clamp(13px, .8rem + .15vw, 14.5px);
    --font-sm: clamp(14px, .875rem + .18vw, 16px);
    --line: #e2e8f0;
    --muted: #5a6677;
    --navy: #18283a;
    --pale: #fbecef;
    --sidebar-active: #991b32;
    --ink: #1f2937;
    position: fixed;
    z-index: 10;
    inset: 0 auto 0 0;
    display: flex;
    width: var(--sidebar-width);
    flex-direction: column;
    padding: clamp(14px, 2vh, 20px) 12px;
    color: var(--ink);
    background: #fff;
    border-right: 1px solid var(--line);
    transition: width .2s ease, padding .2s ease, background-color .2s ease;
}

.sidebar-header {
    display: flex;
    width: 100%;
    align-items: center;
}

.brand-link {
    display: flex;
    min-width: 0;
    min-height: 48px;
    flex: 1;
    align-items: center;
    gap: 10px;
    padding: 0 4px;
    color: #fff;
    text-decoration: none;
}

.brand-link img {
    display: block;
    width: clamp(36px, 3.2vw, 42px);
    height: clamp(36px, 3.2vw, 42px);
    object-fit: contain;
    background: #fff;
}

.brand-copy {
    color: var(--ink);
    font-size: var(--font-sm);
    font-weight: 700;
    letter-spacing: .015em;
    line-height: 1.2;
    white-space: nowrap;
}

.sidebar-toggle {
    position: absolute;
    z-index: 12;
    top: 25px;
    right: -28px;
    display: grid;
    width: 28px;
    height: 32px;
    flex: 0 0 28px;
    place-items: center;
    border: 1px solid var(--line);
    border-radius: 0 7px 7px 0;
    color: var(--sidebar-active);
    background: #fff;
    box-shadow: 2px 2px 6px #1725361a;
    cursor: pointer;
    transition: color .2s ease, background-color .2s ease, border-color .2s ease;
}

.sidebar-toggle:hover {
    color: #fff;
    background: var(--sidebar-active);
    border-color: var(--sidebar-active);
}

.sidebar-toggle svg {
    width: 16px;
    height: 16px;
    transition: transform .2s ease;
}

.side-nav {
    display: flex;
    width: 100%;
    min-height: 0;
    flex-direction: column;
    gap: 6px;
    margin-top: clamp(14px, 2vh, 22px);
    overflow-y: auto;
    scrollbar-width: thin;
}

.nav-item {
    display: flex;
    width: 100%;
    min-height: clamp(38px, 4vh, 44px);
    align-items: center;
    gap: 14px;
    padding: 0 10px;
    border: 0;
    border-radius: 7px;
    color: #5a6677;
    background: transparent;
    text-align: left;
    text-decoration: none;
}

.nav-item svg {
    width: clamp(18px, 1.4vw, 20px);
    height: clamp(18px, 1.4vw, 20px);
    flex: 0 0 auto;
}

.nav-item span {
    font-size: var(--font-sm);
    font-weight: 500;
}

.nav-item:hover,
.nav-item.active {
    color: #fff;
    background: var(--sidebar-active);
}

.nav-item:hover svg,
.nav-item.active svg {
    color: #fff;
}

.nav-item[aria-disabled="true"] {
    cursor: not-allowed;
    opacity: .75;
}

.nav-group {
    width: 100%;
    flex: 0 0 auto;
}

.nav-group-toggle {
    display: flex;
    min-height: clamp(38px, 4vh, 44px);
    align-items: center;
    gap: 14px;
    padding: 0 10px;
    border-radius: 7px;
    color: #5a6677;
    cursor: pointer;
    list-style: none;
}

.nav-group-toggle::-webkit-details-marker {
    display: none;
}

.nav-group-toggle::after {
    width: 7px;
    height: 7px;
    margin-left: auto;
    border-right: 1.5px solid currentColor;
    border-bottom: 1.5px solid currentColor;
    content: "";
    transform: rotate(45deg) translateY(-2px);
}

.nav-group[open] > .nav-group-toggle::after {
    transform: rotate(225deg) translate(-1px, -1px);
}

.nav-group-toggle:hover,
.nav-group-toggle.active,
.nav-group[open] > .nav-group-toggle {
    color: #fff;
    background: var(--sidebar-active);
}

.nav-group-toggle svg {
    width: clamp(18px, 1.4vw, 20px);
    height: clamp(18px, 1.4vw, 20px);
    flex: 0 0 auto;
}

.nav-group-toggle span {
    font-size: var(--font-sm);
    font-weight: 500;
}

.nav-subnav {
    display: grid;
    gap: 3px;
    margin: 3px 0 4px 19px;
    padding-left: 9px;
    border-left: 1px solid var(--line);
}

.nav-child {
    display: flex;
    min-height: clamp(30px, 3.2vh, 34px);
    align-items: center;
    padding: 0 9px;
    border-radius: 7px;
    color: #5a6677;
    font-size: var(--font-xs);
    text-decoration: none;
}

.nav-child:hover,
.nav-child.active {
    color: #fff;
    background: var(--sidebar-active);
}

.sidebar-spacer {
    flex: 1;
}

.user-avatar {
    display: flex;
    width: 100%;
    min-height: 52px;
    align-items: center;
    gap: 9px;
    margin-bottom: 0;
    padding: 7px 4px 0;
    border-top: 1px solid var(--line);
    color: var(--ink);
}

.user-avatar::before {
    display: grid;
    width: 32px;
    height: 32px;
    flex: 0 0 auto;
    place-items: center;
    border-radius: 50%;
    color: #42536a;
    background: #edf1f5;
    content: attr(data-initials);
    font-size: var(--font-xs);
    font-weight: 700;
}

.user-meta {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
    gap: 2px;
}

.user-name {
    min-width: 0;
    overflow: hidden;
    color: var(--ink);
    font-size: var(--font-sm);
    font-weight: 650;
    line-height: 1.25;
    text-overflow: ellipsis;
}

.user-role {
    overflow: hidden;
    color: var(--muted);
    font-size: var(--font-xs);
    font-weight: 500;
    line-height: 1.25;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sidebar-logout-form {
    flex: 0 0 auto;
    margin: 0;
}

.sidebar-logout {
    display: grid;
    width: 30px;
    height: 30px;
    place-items: center;
    margin-left: 0;
    padding: 0;
    border: 1px solid transparent;
    border-radius: 6px;
    color: var(--muted);
    background: transparent;
    font-size: 0;
    cursor: pointer;
}

.sidebar-logout svg {
    width: 16px;
    height: 16px;
}

.sidebar-logout:hover {
    border-color: #f1d6dc;
    color: var(--sidebar-active);
    background: var(--pale);
}

html.sidebar-collapsed {
    --sidebar-width: 68px;
}

html.sidebar-collapsed .sidebar {
    padding-right: 8px;
    padding-left: 8px;
    border-right-color: #e4e7ec;
    background: #fff;
}

html.sidebar-collapsed .brand-link {
    justify-content: center;
    padding: 0;
}

html.sidebar-collapsed .brand-link img {
    width: 36px;
    height: 36px;
    background: #fff;
}

html.sidebar-collapsed .brand-copy,
html.sidebar-collapsed .nav-item span,
html.sidebar-collapsed .nav-group-toggle span,
html.sidebar-collapsed .user-meta {
    display: none;
}

html.sidebar-collapsed .sidebar-toggle {
    color: var(--sidebar-active);
    border-color: #e4e7ec;
    background: #fff;
}

html.sidebar-collapsed .sidebar-toggle:hover {
    background: #fbecef;
}

html.sidebar-collapsed .sidebar-toggle svg {
    transform: rotate(180deg);
}

html.sidebar-collapsed .side-nav {
    align-items: center;
}

html.sidebar-collapsed .nav-item {
    justify-content: center;
    padding: 0;
    color: #7d8795;
}

html.sidebar-collapsed .nav-item:hover,
html.sidebar-collapsed .nav-item.active {
    color: #fff;
    background: var(--sidebar-active);
}

html.sidebar-collapsed .nav-item:hover svg,
html.sidebar-collapsed .nav-item.active svg {
    color: #fff;
}

html.sidebar-collapsed .nav-group {
    width: 100%;
}

html.sidebar-collapsed .nav-group-toggle {
    justify-content: center;
    padding: 0;
    color: #7d8795;
}

html.sidebar-collapsed .nav-group-toggle::after,
html.sidebar-collapsed .nav-subnav {
    display: none;
}

html.sidebar-collapsed .nav-group-toggle.active {
    color: #fff;
    background: var(--sidebar-active);
}

html.sidebar-collapsed .user-avatar {
    justify-content: center;
    padding: 0;
    border-color: #e4e7ec;
}

html.sidebar-collapsed .sidebar-logout {
    display: none;
}

@media (max-width: 650px) {
    :root,
    html.sidebar-collapsed {
        --sidebar-width: 56px;
    }

    .sidebar {
        padding-right: 7px;
        padding-left: 7px;
    }

    .brand-copy,
    .nav-item span,
    .nav-group-toggle span,
    .nav-group-toggle::after,
    .nav-subnav,
    .user-meta,
    .sidebar-logout {
        display: none;
    }

    .brand-link,
    .nav-item,
    .nav-group-toggle,
    .user-avatar {
        justify-content: center;
        padding-right: 0;
        padding-left: 0;
    }
}

html.sidebar-collapsed.sidebar-group-expanded {
    --sidebar-width: 226px;
}

html.sidebar-collapsed.sidebar-group-expanded .sidebar {
    padding-right: 12px;
    padding-left: 12px;
    box-shadow: 8px 0 24px #1725361a;
}

html.sidebar-collapsed.sidebar-group-expanded .brand-link {
    justify-content: flex-start;
    padding: 0 4px;
}

html.sidebar-collapsed.sidebar-group-expanded .brand-link img {
    width: clamp(36px, 3.2vw, 42px);
    height: clamp(36px, 3.2vw, 42px);
}

html.sidebar-collapsed.sidebar-group-expanded .brand-copy,
html.sidebar-collapsed.sidebar-group-expanded .nav-item span,
html.sidebar-collapsed.sidebar-group-expanded .nav-group-toggle span {
    display: inline;
}

html.sidebar-collapsed.sidebar-group-expanded .sidebar-toggle svg {
    transform: none;
}

html.sidebar-collapsed.sidebar-group-expanded .side-nav {
    align-items: stretch;
    overflow-x: hidden;
    overflow-y: auto;
}

html.sidebar-collapsed.sidebar-group-expanded .nav-item {
    justify-content: flex-start;
    padding: 0 10px;
}

html.sidebar-collapsed.sidebar-group-expanded .nav-group-toggle {
    justify-content: flex-start;
    padding: 0 10px;
}

html.sidebar-collapsed.sidebar-group-expanded .nav-group-toggle::after {
    position: static;
    right: auto;
    bottom: auto;
    display: block;
    width: 7px;
    height: 7px;
    margin-left: auto;
    transform: rotate(45deg) translateY(-2px);
}

html.sidebar-collapsed.sidebar-group-expanded .nav-group[open] > .nav-group-toggle::after {
    transform: rotate(225deg) translate(-1px, -1px);
}

html.sidebar-collapsed.sidebar-group-expanded .nav-subnav {
    position: static;
    z-index: auto;
    top: auto;
    left: auto;
    display: grid;
    width: auto;
    min-width: 0;
    max-width: none;
    max-height: none;
    gap: 3px;
    overflow: visible;
    margin: 3px 0 4px 19px;
    padding: 0 0 0 9px;
    border: 0;
    border-left: 1px solid var(--line);
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}

html.sidebar-collapsed.sidebar-group-expanded .user-meta {
    display: flex;
}

html.sidebar-collapsed.sidebar-group-expanded .user-avatar {
    justify-content: flex-start;
    padding: 7px 4px 0;
}

html.sidebar-collapsed.sidebar-group-expanded .sidebar-logout {
    display: grid;
}

@media (max-width: 650px) {
    html.sidebar-collapsed.sidebar-group-expanded {
        --sidebar-width: min(226px, calc(100vw - 32px));
    }

    html.sidebar-collapsed.sidebar-group-expanded .sidebar-toggle {
        display: grid;
    }

    html.sidebar-collapsed.sidebar-group-expanded .main,
    html.sidebar-collapsed.sidebar-group-expanded .workspace {
        width: calc(100% - 56px);
        margin-left: 56px;
    }
}