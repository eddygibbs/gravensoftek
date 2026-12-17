<?php
/**
 * Seed content — courses taught by Imran (React web and React Native).
 */

declare(strict_types=1);

return [

// =====================================================================
[
    'slug' => 'modern-web-apps-react',
    'title' => 'Modern Web Apps with React',
    'subtitle' => 'Components, state, data fetching and performance — build a fast, accessible React app that works on a budget phone.',
    'instructor' => 'imran', 'category' => 'web-development', 'level' => 'intermediate',
    'weeks' => 10, 'hours' => 7, 'pricing' => 'subscription', 'price' => 0, 'monthly' => 190000, 'early' => null, 'instalments' => 1,
    'every' => 6, 'seats' => 30, 'motif' => 'components', 'featured' => 1, 'order' => 2,
    'tools' => 'React, TypeScript, Vite, React Router, TanStack Query, Vitest',
    'summary' => 'A project-based React course with TypeScript: design components that compose, manage state without chaos, fetch and cache data, and ship an app that loads quickly on a mid-range Android phone over 3G.',
    'description' => '<p>React is easy to start and hard to do well. This course focuses on the decisions that make React apps maintainable: where state lives, how data is fetched and cached, how components are split, and how to keep bundles small.</p><p>You build a boda-boda delivery tracker: riders, orders, live status and a dispatcher view. Every feature is built with TypeScript, tested with Vitest and checked against a performance budget for low-end devices. Access is by monthly subscription — study at the pace of the intake or faster.</p>',
    'outcomes' => [
        'Design reusable, accessible components in TypeScript',
        'Choose the right home for every piece of state',
        'Fetch, cache and update server data with TanStack Query',
        'Build routing, forms and optimistic updates',
        'Test components and hooks with Vitest and Testing Library',
        'Meet a performance budget on low-end devices',
    ],
    'requirements' => ['Solid JavaScript (functions, arrays, promises)', 'Basic HTML and CSS', 'Node.js installed'],
    'audience' => ['Front-end developers moving to React', 'Back-end developers who need a modern front end', 'Bootcamp graduates levelling up'],
    'capstone' => 'Ship a React and TypeScript application with routing, server data, at least one optimistic update, tests and a documented performance budget.',
    'live' => ['day' => 2, 'time' => '19:00', 'minutes' => 75],
    'modules' => [
        ['title' => 'Thinking in components', 'summary' => 'Props, composition and TypeScript.', 'items' => [
            ['lesson', 'Components as a design language', 20, true, '<p>A component is a promise: given these props, I render this. Good components are small, predictable and named after what they mean in the product (<code>OrderStatusBadge</code>), not how they look (<code>GreenPill</code>).</p>'],
            ['lesson', 'TypeScript for React props', 30, false, '<p>Type props explicitly, use union types for variants and let the compiler catch the bugs you used to find in the browser.</p><pre><code>type Status = \'pending\' | \'picked\' | \'delivered\';\nfunction OrderStatusBadge({ status }: { status: Status }) { /* … */ }</code></pre>'],
            ['lesson', 'Composition over configuration', 25, false, '<p>Prefer children and small building blocks to components with twenty boolean props. Your future self will thank you when the design changes.</p>'],
            ['assignment', 'Component kit for the tracker', 'Build typed, accessible components for the delivery tracker: status badge, rider card, order row and an empty state. Document each with a short usage example.', 'link,text', 9],
        ]],
        ['title' => 'State and effects', 'summary' => 'Where data lives and why.', 'items' => [
            ['lesson', 'Local, lifted and derived state', 30, false, '<p>Keep state as close to where it is used as possible, lift it only when siblings need it and never store what you can derive. Most "state management problems" are derived state stored twice.</p>'],
            ['lesson', 'Effects: when you actually need them', 25, false, '<p>Effects synchronise React with something outside it — a timer, a subscription, the document title. If you are using an effect to compute something from props, you do not need it.</p>'],
            ['lesson', 'Forms that feel fast', 30, false, '<p>Controlled inputs, validation on blur, clear error messages and a submit button that tells the truth about what is happening.</p>'],
        ]],
        ['title' => 'Server data and routing', 'summary' => 'Fetching, caching and navigation.', 'items' => [
            ['lesson', 'TanStack Query fundamentals', 35, false, '<p>Treat server data as a cache, not as state. Queries have keys, become stale and refetch; mutations invalidate the queries they affect.</p>'],
            ['lesson', 'Optimistic updates', 25, false, '<p>When a dispatcher assigns a rider, show it immediately and roll back if the server refuses. It feels instant even on a slow network.</p>'],
            ['lesson', 'Routing and code splitting', 25, false, '<p>Split by route with lazy loading so the rider view never downloads the dispatcher\'s charts.</p>'],
            ['assignment', 'Live dispatcher view', 'Build the dispatcher view: list orders from the provided API, assign riders with an optimistic update and handle failures gracefully.', 'link,text', 41],
        ]],
        ['title' => 'Quality and shipping', 'summary' => 'Tests, accessibility and performance.', 'items' => [
            ['lesson', 'Testing what users do', 30, false, '<p>Test behaviour, not implementation: render, interact, assert on what the user sees. A few well-chosen tests beat a hundred brittle ones.</p>'],
            ['lesson', 'Performance budgets for low-end phones', 25, false, '<p>Measure on a throttled mid-range Android profile. Set a budget for JavaScript size and interaction delay, and fail the build when it is exceeded.</p>'],
            ['assignment', 'Capstone: ship the tracker', 'Ship the delivery tracker (or an app of comparable scope) with routing, server data, an optimistic update, tests and a short performance report against your budget. Submit the live link and repository.', 'link,text', 68, true],
        ]],
    ],
],

// =====================================================================
[
    'slug' => 'mobile-apps-react-native',
    'title' => 'Mobile Apps with React Native',
    'subtitle' => 'One codebase, real Android and iOS apps — offline-first, mobile-money aware and ready for the Play Store.',
    'instructor' => 'imran', 'category' => 'mobile-development', 'level' => 'intermediate',
    'weeks' => 10, 'hours' => 8, 'pricing' => 'subscription', 'price' => 0, 'monthly' => 210000, 'early' => null, 'instalments' => 1,
    'every' => 8, 'seats' => 24, 'motif' => 'phone', 'featured' => 0, 'order' => 4,
    'tools' => 'React Native, Expo, TypeScript, SQLite, push notifications, EAS Build',
    'summary' => 'Build and publish a production-quality mobile app with React Native and Expo: navigation, offline storage and sync, push notifications, device features and a release on the Play Store.',
    'description' => '<p>In East Africa the phone is the computer. This course teaches you to build apps that respect that: they open fast, keep working without data, sync when the network returns and do not drain a battery. You build a field data collection app for a savings group — members, contributions and loan repayments — that works offline and syncs to a server.</p><p>You finish with a signed build on the Google Play internal testing track. Access is by monthly subscription.</p>',
    'outcomes' => [
        'Build cross-platform apps with React Native, Expo and TypeScript',
        'Design navigation and screens that feel native',
        'Store data locally with SQLite and sync reliably',
        'Use device features: camera, location, notifications',
        'Handle mobile-money style payment flows in the interface',
        'Build, sign and publish to the Play Store',
    ],
    'requirements' => ['React fundamentals (or Modern Web Apps with React)', 'An Android phone for testing', 'Node.js installed'],
    'audience' => ['React developers going mobile', 'Teams building field and agent apps', 'Founders validating a mobile product'],
    'capstone' => 'Publish an offline-first mobile app with local storage, sync, at least one device feature and push notifications to the Play Store internal testing track.',
    'live' => ['day' => 4, 'time' => '19:00', 'minutes' => 75],
    'modules' => [
        ['title' => 'React Native foundations', 'summary' => 'Expo, layout and navigation.', 'items' => [
            ['lesson', 'Why React Native for East African products', 15, true, '<p>Most users are on Android phones with limited storage and intermittent data. React Native lets a small team ship to Android and iOS from one TypeScript codebase while still using native components and device APIs.</p>'],
            ['lesson', 'Expo set-up and your first screen', 30, false, '<p>Create a project with Expo, run it on your own phone with Expo Go and build a members list screen with <code>FlatList</code>, which renders long lists efficiently.</p>'],
            ['lesson', 'Navigation patterns', 30, false, '<p>Use stack navigation for drill-down, tabs for top-level sections and keep the back button meaningful on Android.</p>'],
            ['assignment', 'Members screens', 'Build the members list and member detail screens with navigation, search and an empty state. Submit an Expo link and screenshots.', 'link,file', 9],
        ]],
        ['title' => 'Offline-first data', 'summary' => 'Local storage and sync.', 'items' => [
            ['lesson', 'SQLite on the device', 35, false, '<p>Store members, contributions and repayments locally with expo-sqlite. Every write goes to the device first; the network is an optimisation, not a requirement.</p>'],
            ['lesson', 'Sync queues and conflict rules', 35, false, '<p>Queue changes with timestamps and IDs generated on the device. When two treasurers edit the same record, decide the rule in advance and show the user what happened.</p>'],
            ['lesson', 'Designing for no network', 20, false, '<p>Show sync status clearly, never lose a typed entry, and make "last synced 3 hours ago" visible rather than hiding it.</p>'],
            ['assignment', 'Offline contributions', 'Record contributions offline, queue them and sync to the provided API when online. Demonstrate airplane-mode use in a short video.', 'link,file', 34],
        ]],
        ['title' => 'Device features', 'summary' => 'Camera, location and notifications.', 'items' => [
            ['lesson', 'Camera and receipts', 25, false, '<p>Capture a photo of a paper receipt, compress it before storage and upload it in the background when the network allows.</p>'],
            ['lesson', 'Push notifications', 30, false, '<p>Register for notifications with user consent, send meeting reminders from the server and deep-link into the right screen.</p>'],
            ['lesson', 'Payment flows in the interface', 25, false, '<p>Design the screens around a mobile money payment: reference entry, pending state, confirmation and failure, with clear language and no double submissions.</p>'],
        ]],
        ['title' => 'Release', 'summary' => 'Builds, signing and the Play Store.', 'items' => [
            ['lesson', 'Builds and signing with EAS', 30, false, '<p>Configure app identifiers, icons and splash screens, then produce a signed Android build with EAS Build.</p>'],
            ['lesson', 'Publishing and updates', 20, false, '<p>Upload to the Play Store internal testing track, write a privacy policy and plan over-the-air updates for JavaScript fixes.</p>'],
            ['assignment', 'Capstone: publish your app', 'Publish an offline-first app with local storage and sync, one device feature and push notifications to the Play Store internal testing track. Submit the testing link, repository and a one-page release note.', 'link,text', 68, true],
        ]],
    ],
],

];
