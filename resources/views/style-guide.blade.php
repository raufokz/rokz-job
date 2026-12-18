<!DOCTYPE html>
<html lang="en" class="h-full bg-wash">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ROKZ UI Component Library & Style Guide</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased text-ink bg-wash p-8">

    <div class="max-w-6xl mx-auto space-y-12">
        <!-- Header -->
        <div class="border-b border-line pb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-ink">ROKZ UI Design System</h1>
                <p class="text-sm text-slate mt-1">Component matrix and token gallery (Local Dev Only)</p>
            </div>
            <x-ui.badge variant="primary">Design Tokens Active</x-ui.badge>
        </div>

        <!-- Section 1: Buttons -->
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-ink">Buttons (<code class="text-xs bg-line px-2 py-0.5 rounded">&lt;x-ui.button&gt;</code>)</h2>
            <x-ui.card>
                <div class="flex flex-wrap items-center gap-4">
                    <x-ui.button variant="primary">Primary Button</x-ui.button>
                    <x-ui.button variant="secondary">Secondary Button</x-ui.button>
                    <x-ui.button variant="outline">Outline Button</x-ui.button>
                    <x-ui.button variant="ghost">Ghost Button</x-ui.button>
                    <x-ui.button variant="danger">Danger Button</x-ui.button>
                    <x-ui.button variant="primary" disabled>Disabled State</x-ui.button>
                </div>
                <div class="flex items-center gap-4 mt-6">
                    <x-ui.button size="sm">Small Size</x-ui.button>
                    <x-ui.button size="md">Medium Size</x-ui.button>
                    <x-ui.button size="lg">Large Size</x-ui.button>
                </div>
            </x-ui.card>
        </section>

        <!-- Section 2: Form Controls -->
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-ink">Form Inputs</h2>
            <x-ui.card>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <x-ui.input label="Standard Input" placeholder="Enter text..." hint="Helper message goes here" />
                    <x-ui.input label="Error State Input" placeholder="Enter text..." error="This field is required." />
                    <x-ui.select label="Select Dropdown">
                        <option>Option 1</option>
                        <option>Option 2</option>
                    </x-ui.select>
                    <x-ui.textarea label="Textarea Input" placeholder="Write description..." />
                </div>
            </x-ui.card>
        </section>

        <!-- Section 3: Badges -->
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-ink">Badges (<code class="text-xs bg-line px-2 py-0.5 rounded">&lt;x-ui.badge&gt;</code>)</h2>
            <x-ui.card>
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.badge variant="neutral">Neutral</x-ui.badge>
                    <x-ui.badge variant="primary">Primary</x-ui.badge>
                    <x-ui.badge variant="success">Success</x-ui.badge>
                    <x-ui.badge variant="warn">Warning</x-ui.badge>
                    <x-ui.badge variant="danger">Danger</x-ui.badge>
                    <x-ui.badge variant="accent">Accent</x-ui.badge>
                </div>
            </x-ui.card>
        </section>

        <!-- Section 4: Metrics / Stats -->
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-ink">Stat Cards (<code class="text-xs bg-line px-2 py-0.5 rounded">&lt;x-ui.stat&gt;</code>)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <x-ui.stat label="Total Applications" value="1,248" trend="+14.2%" trendDirection="up" />
                <x-ui.stat label="Bounce Rate" value="2.4%" trend="-0.8%" trendDirection="down" />
                <x-ui.stat label="Active Listings" value="38" trend="0%" trendDirection="neutral" />
            </div>
        </section>

        <!-- Section 5: Alerts -->
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-ink">Alerts (<code class="text-xs bg-line px-2 py-0.5 rounded">&lt;x-ui.alert&gt;</code>)</h2>
            <div class="space-y-3">
                <x-ui.alert type="info" title="Information Alert">This is an informational notice regarding platform updates.</x-ui.alert>
                <x-ui.alert type="success" title="Success Alert">Your ATS Resume has been generated and saved successfully!</x-ui.alert>
                <x-ui.alert type="warning" title="Warning Alert">Your company profile is missing a verified domain.</x-ui.alert>
                <x-ui.alert type="danger" title="Danger Alert" dismissible>There was an error processing your request.</x-ui.alert>
            </div>
        </section>

        <!-- Section 6: Empty States -->
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-ink">Empty State Component</h2>
            <x-ui.empty-state
                title="No items found"
                description="When no records exist, empty states guide users toward their primary action."
                icon="briefcase"
                actionUrl="#"
                actionLabel="Create Item Now"
            />
        </section>

        <!-- Section 7: Job Card Preview -->
        <section class="space-y-4">
            <h2 class="text-xl font-bold text-ink">Job Card Preview (<code class="text-xs bg-line px-2 py-0.5 rounded">&lt;x-ui.job-card&gt;</code>)</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <x-ui.job-card :job="$dummyJob" featured />
                <x-ui.job-card :job="$dummyJob" />
            </div>
        </section>
    </div>

    @livewireScripts
</body>
</html>
