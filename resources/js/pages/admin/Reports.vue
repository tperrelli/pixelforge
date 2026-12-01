<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Admin Reports', href: '/admin/reports' },
        ],
    },
});

defineProps<{
    reports: Array<{
        date: string;
        user: {
            id: number;
            name: string;
            email: string;
        };
        credit_spend: string;
        provider_cost: string;
        profit: string;
    }>;
}>();
</script>

<template>
    <Head title="Admin Reports" />

    <div class="flex h-full flex-1 flex-col gap-6 rounded-xl p-4 md:p-6 w-full max-w-7xl mx-auto">
        <div class="mb-2">
            <h2 class="text-2xl font-bold tracking-tight text-foreground">Financial Reports</h2>
            <p class="text-muted-foreground mt-1">Daily aggregated revenue and provider costs.</p>
        </div>
        
        <div class="relative flex-1 rounded-xl border border-sidebar-border/70 dark:border-sidebar-border bg-background shadow-sm overflow-hidden">
            <div v-if="reports.length === 0" class="flex flex-col items-center justify-center h-[40vh] text-center">
                <p class="text-muted-foreground">No succeeded generations recorded yet.</p>
            </div>

            <div v-else class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-muted-foreground uppercase bg-muted/50 border-b border-border">
                        <tr>
                            <th scope="col" class="px-6 py-4 font-medium">Date</th>
                            <th scope="col" class="px-6 py-4 font-medium">User</th>
                            <th scope="col" class="px-6 py-4 font-medium text-right">Credit Spend (Charged)</th>
                            <th scope="col" class="px-6 py-4 font-medium text-right">Provider Cost</th>
                            <th scope="col" class="px-6 py-4 font-medium text-right">Profit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="(row, index) in reports" :key="index" class="hover:bg-muted/30 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap font-medium text-foreground">
                                {{ row.date }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="font-medium text-foreground">{{ row.user.name }}</div>
                                <div class="text-muted-foreground text-xs mt-0.5">{{ row.user.email }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-medium text-foreground">
                                {{ row.credit_spend }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-destructive font-medium">
                                {{ row.provider_cost }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right font-bold text-emerald-600 dark:text-emerald-500">
                                {{ row.profit }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
