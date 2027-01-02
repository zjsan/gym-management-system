<template>
    <div class="space-y-5">
        <!-- Error & Status Alerts (403 / 422 / Success) -->
        <div v-if="adjustDaysError || successMessage" class="mb-3 space-y-2">
            <Alert
                v-if="adjustDaysError"
                variant="destructive"
                class="bg-white border-[#F8313B]/40 text-[#0F1115]"
            >
                <ShieldAlert class="w-4 h-4 text-[#F8313B]" />
                <AlertTitle class="text-xs font-bold text-[#F8313B]">
                    Adjustment Notice
                </AlertTitle>
                <AlertDescription
                    class="text-xs text-zinc-700 flex items-center justify-between gap-3"
                >
                    <span>{{ adjustDaysError }}</span>
                    <button
                        type="button"
                        @click="adjustDaysError = ''"
                        class="text-[11px] font-semibold underline shrink-0 cursor-pointer"
                    >
                        Dismiss
                    </button>
                </AlertDescription>
            </Alert>

            <Alert
                v-if="successMessage"
                class="bg-emerald-50/70 border-emerald-200 text-[#0F1115]"
            >
                <AlertDescription
                    class="text-xs font-medium text-emerald-900 flex items-center justify-between gap-3"
                >
                    <span>{{ successMessage }}</span>
                    <button
                        type="button"
                        @click="successMessage = ''"
                        class="text-[11px] font-semibold underline shrink-0 cursor-pointer"
                    >
                        Dismiss
                    </button>
                </AlertDescription>
            </Alert>
        </div>

        <!-- Single Self-Contained Member Directory Card -->
        <Card
            class="bg-white border-zinc-200/80 shadow-2xs rounded-xl overflow-hidden"
        >
            <!-- Unified Toolbar: Status Tabs + Search + Reset + Register CTA -->
            <div
                class="pt-1 p-3 sm:px-5 border-b border-zinc-200/80 bg-zinc-50/40 flex flex-col lg:flex-row lg:items-center justify-between gap-3"
            >
                <!-- Segmented Status Tabs -->
                <div class="flex items-center gap-3 flex-wrap">
                    <div
                        role="tablist"
                        aria-label="Filter members by status"
                        class="inline-flex items-center p-1 rounded-lg bg-zinc-100/90 border border-zinc-200/70 overflow-x-auto max-w-full"
                    >
                        <button
                            v-for="tab in statusTabs"
                            :key="tab.value"
                            type="button"
                            role="tab"
                            :aria-selected="
                                memberStore.statusFilter === tab.value
                            "
                            @click="selectStatusTab(tab.value)"
                            :class="[
                                'px-2.5 py-1 rounded-md text-xs font-semibold transition-all whitespace-nowrap cursor-pointer',
                                memberStore.statusFilter === tab.value
                                    ? 'bg-white text-[#0F1115] shadow-2xs ring-1 ring-zinc-200/80'
                                    : 'text-zinc-500 hover:text-[#0F1115]',
                            ]"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <span
                        class="hidden sm:inline text-xs text-zinc-500 tabular-nums font-medium"
                    >
                        <strong class="font-semibold text-[#0F1115]">{{
                            totalItems
                        }}</strong>
                        {{ totalItems === 1 ? "member" : "members" }}
                    </span>
                </div>

                <!-- Right Controls: Search Input + Reset + Register Member -->
                <div
                    class="flex flex-col sm:flex-row sm:items-center gap-2 lg:justify-end"
                >
                    <div class="relative w-full sm:w-64">
                        <Search
                            class="w-3.5 h-3.5 text-zinc-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"
                        />
                        <Input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search name, ID, or email..."
                            class="pl-8.5 pr-8 h-9 bg-white border-zinc-200/90 text-xs text-[#0F1115] placeholder:text-zinc-400 focus-visible:ring-[#F8313B]/20 focus-visible:border-[#F8313B]"
                        />
                        <button
                            v-if="searchQuery || memberStore.statusFilter"
                            type="button"
                            @click="handleResetFilters"
                            title="Clear search and filters"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-zinc-400 hover:text-[#0F1115] transition-colors cursor-pointer"
                        >
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <Button
                            v-if="searchQuery || memberStore.statusFilter"
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="handleResetFilters"
                            class="h-9 px-3 rounded-lg border-zinc-200/90 bg-white hover:bg-zinc-50 text-xs font-semibold text-zinc-600 hover:text-[#0F1115] gap-1.5 cursor-pointer"
                        >
                            <RotateCcw class="w-3.5 h-3.5 text-zinc-500" />
                            <span>Reset</span>
                        </Button>

                        <Button
                            type="button"
                            @click="openCreateModal"
                            class="h-9 px-3.5 rounded-lg bg-[#F8313B] hover:bg-[#e0242e] active:scale-[0.99] text-white text-xs font-bold shadow-sm shadow-[#F8313B]/20 gap-1.5 transition-all shrink-0 cursor-pointer"
                        >
                            <UserPlus class="w-3.5 h-3.5 shrink-0" />
                            <span>Register Member</span>
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Data Table -->
            <div class="w-full overflow-x-auto">
                <Table
                    class="w-full min-w-[920px] table-auto text-xs border-collapse"
                >
                    <TableHeader
                        class="bg-zinc-50/70 border-b border-zinc-200/80 [&_tr]:border-b-0"
                    >
                        <TableRow class="hover:bg-transparent border-none">
                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 min-w-[230px]"
                            >
                                Member
                            </TableHead>

                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 min-w-[220px]"
                            >
                                Contact &amp; Address
                            </TableHead>

                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-left text-[11px] font-semibold uppercase tracking-wider text-zinc-500 min-w-[155px]"
                            >
                                Validity
                            </TableHead>

                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-center text-[11px] font-semibold uppercase tracking-wider text-zinc-500 min-w-[120px]"
                            >
                                Status
                            </TableHead>

                            <TableHead
                                class="h-auto py-3 px-4 sm:px-5 text-[11px] font-semibold uppercase tracking-wider text-zinc-500 w-[1%] whitespace-nowrap min-w-[148px]"
                            >
                                <div class="flex items-center justify-end">
                                    <span>Actions</span>
                                </div>
                            </TableHead>
                        </TableRow>
                    </TableHeader>

                    <TableBody
                        class="divide-y divide-zinc-100 [&_tr:last-child]:border-0"
                    >
                        <!-- Loading Skeletons -->
                        <template
                            v-if="
                                memberStore.loading &&
                                !memberStore.members.length
                            "
                        >
                            <TableRow
                                v-for="n in 6"
                                :key="n"
                                class="border-zinc-100 hover:bg-transparent"
                            >
                                <TableCell
                                    colspan="5"
                                    class="py-3.5 px-4 sm:px-5"
                                >
                                    <div
                                        class="grid grid-cols-5 items-center gap-4"
                                    >
                                        <div class="flex items-center gap-3">
                                            <Skeleton
                                                class="w-9 h-9 rounded-full bg-zinc-100 shrink-0"
                                            />
                                            <div class="space-y-1.5">
                                                <Skeleton
                                                    class="h-3.5 w-32 bg-zinc-100"
                                                />
                                                <Skeleton
                                                    class="h-3 w-24 bg-zinc-100"
                                                />
                                            </div>
                                        </div>
                                        <div class="space-y-1.5">
                                            <Skeleton
                                                class="h-3.5 w-32 bg-zinc-100"
                                            />
                                            <Skeleton
                                                class="h-3 w-40 bg-zinc-100"
                                            />
                                        </div>
                                        <div class="space-y-1.5">
                                            <Skeleton
                                                class="h-3.5 w-28 bg-zinc-100"
                                            />
                                            <Skeleton
                                                class="h-3 w-24 bg-zinc-100"
                                            />
                                        </div>
                                        <div class="flex justify-center">
                                            <Skeleton
                                                class="h-6 w-20 rounded-md bg-zinc-100"
                                            />
                                        </div>
                                        <div class="flex justify-end">
                                            <Skeleton
                                                class="h-7 w-28 rounded-md bg-zinc-100"
                                            />
                                        </div>
                                    </div>
                                </TableCell>
                            </TableRow>
                        </template>

                        <!-- Empty State -->
                        <TableRow
                            v-else-if="memberStore.members.length === 0"
                            class="hover:bg-transparent"
                        >
                            <TableCell
                                colspan="5"
                                class="py-14 px-4 sm:px-5 text-center"
                            >
                                <div
                                    class="max-w-xs mx-auto flex flex-col items-center"
                                >
                                    <div
                                        class="w-10 h-10 rounded-xl bg-zinc-100 text-zinc-500 flex items-center justify-center mb-3"
                                    >
                                        <Users class="w-5 h-5" />
                                    </div>
                                    <p class="text-xs font-bold text-[#0F1115]">
                                        No members found
                                    </p>
                                    <p
                                        class="text-[11px] text-zinc-500 mt-1 leading-relaxed"
                                    >
                                        Try another search term or status tab,
                                        or register a new member.
                                    </p>
                                    <Button
                                        type="button"
                                        size="sm"
                                        @click="openCreateModal"
                                        class="mt-4 h-8 px-3 rounded-lg bg-[#0F1115] hover:bg-zinc-800 text-white text-xs font-semibold gap-1.5 cursor-pointer"
                                    >
                                        <UserPlus class="w-3.5 h-3.5" />
                                        <span>Register Member</span>
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>

                        <!-- Member Rows -->
                        <TableRow
                            v-for="member in memberStore.members"
                            :key="member.id"
                            class="group border-zinc-100 hover:bg-zinc-50/80 transition-colors"
                        >
                            <!-- 1. Member Identity (Full details preserved across all screen sizes) -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-left align-middle"
                            >
                                <div class="flex items-center gap-3">
                                    <button
                                        type="button"
                                        @click="openDetailModal(member)"
                                        class="shrink-0 cursor-pointer"
                                    >
                                        <img
                                            :src="member.photo_url"
                                            :alt="`${member.first_name} ${member.last_name}`"
                                            class="w-9 h-9 rounded-full border border-zinc-200/80 object-cover bg-zinc-100 hover:ring-1 hover:ring-[#F8313B]/80 transition-all"
                                        />
                                    </button>
                                    <div>
                                        <button
                                            type="button"
                                            @click="openDetailModal(member)"
                                            class="block font-semibold text-[#0F1115] hover:text-[#F8313B] leading-tight text-left transition-colors cursor-pointer"
                                        >
                                            {{ member.first_name }}
                                            {{ member.last_name }}
                                        </button>
                                        <div
                                            class="flex flex-wrap items-center gap-1.5 mt-0.5"
                                        >
                                            <span
                                                class="font-mono text-[11px] font-medium text-zinc-500 tabular-nums"
                                            >
                                                {{ member.membership_no }}
                                            </span>
                                            <span class="text-zinc-300"
                                                >&middot;</span
                                            >
                                            <span
                                                class="text-[11px] text-zinc-400 tabular-nums"
                                            >
                                                {{
                                                    member.age
                                                        ? `${member.age} yrs`
                                                        : "—"
                                                }}
                                            </span>
                                            <span class="text-zinc-300"
                                                >&middot;</span
                                            >
                                            <span
                                                class="text-[11px] text-zinc-400 capitalize"
                                            >
                                                {{ member.gender || "—" }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </TableCell>

                            <!-- 2. Contact, Email & Address -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-left align-middle"
                            >
                                <p
                                    class="text-xs font-medium text-[#0F1115] tabular-nums leading-tight"
                                >
                                    {{ member.contact_number || "—" }}
                                </p>
                                <p
                                    :title="member.email"
                                    class="text-[11px] text-zinc-600 break-all mt-0.5"
                                >
                                    {{ member.email || "No email" }}
                                </p>
                                <p
                                    :title="member.address"
                                    class="text-[11px] text-zinc-400 mt-0.5"
                                >
                                    {{ member.address || "No address on file" }}
                                </p>
                            </TableCell>

                            <!-- 3. Validity Period -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-left align-middle text-[11px] whitespace-nowrap"
                            >
                                <div
                                    class="font-semibold tabular-nums leading-tight"
                                    :class="
                                        isExpired(member.membership_end)
                                            ? 'text-[#F8313B]'
                                            : 'text-[#0F1115]'
                                    "
                                >
                                    Ends {{ member.membership_end }}
                                </div>
                                <div class="text-zinc-400 tabular-nums mt-0.5">
                                    From {{ member.membership_start }}
                                </div>
                            </TableCell>

                            <!-- 4. Status Pill (Centered) -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-center align-middle whitespace-nowrap"
                            >
                                <span
                                    :class="[
                                        'inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold border select-none',
                                        member.is_active
                                            ? 'bg-zinc-50 text-[#0F1115] border-zinc-200/90'
                                            : 'bg-[#F8313B]/[0.06] text-[#F8313B] border-[#F8313B]/20',
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'w-1.5 h-1.5 rounded-full shrink-0',
                                            member.is_active
                                                ? 'bg-emerald-500'
                                                : 'bg-[#F8313B]',
                                        ]"
                                    />
                                    <span>{{
                                        member.is_active ? "Active" : "Expired"
                                    }}</span>
                                </span>
                            </TableCell>

                            <!-- 5. Actions Cell -->
                            <TableCell
                                class="py-3.5 px-4 sm:px-5 text-right align-middle whitespace-nowrap"
                            >
                                <div
                                    class="inline-flex items-center justify-end gap-1.5"
                                >
                                    <div
                                        class="inline-flex items-center h-7 rounded-md border border-zinc-200/90 bg-white divide-x divide-zinc-200/80 shadow-2xs shrink-0"
                                    >
                                        <button
                                            type="button"
                                            @click="openEditModal(member)"
                                            title="Edit member profile"
                                            class="inline-flex items-center justify-center gap-1.5 h-full px-2.5 text-[11px] font-semibold text-zinc-700 hover:text-[#0F1115] hover:bg-zinc-50 rounded-l-md transition-colors cursor-pointer"
                                        >
                                            <Pencil
                                                class="w-3 h-3 text-zinc-500 shrink-0"
                                            />
                                            <span>Edit</span>
                                        </button>

                                        <button
                                            type="button"
                                            @click="openQrModal(member)"
                                            title="View or print member QR pass"
                                            class="inline-flex items-center justify-center gap-1.5 h-full px-2.5 text-[11px] font-semibold text-[#0F1115] hover:bg-zinc-50 rounded-r-md transition-colors cursor-pointer"
                                        >
                                            <QrCode
                                                class="w-3.5 h-3.5 text-[#F8313B] shrink-0"
                                            />
                                            <span>QR</span>
                                        </button>

                                        <button
                                            type="button"
                                            v-if="authStore.isStaff"
                                            @click="openDetailModal(member)"
                                            title="View member details"
                                            class="inline-flex items-center justify-center gap-1.5 h-full px-2.5 text-[11px] font-semibold text-[#0F1115] hover:bg-zinc-50 rounded-r-md transition-colors cursor-pointer"
                                        >
                                            <Eye
                                                class="w-3.5 h-3.5 text-zinc-500"
                                            />
                                            <span>View Details</span>
                                        </button>
                                    </div>

                                    <DropdownMenu v-if="isAdmin">
                                        <DropdownMenuTrigger as-child>
                                            <button
                                                type="button"
                                                aria-label="More member actions"
                                                class="inline-flex items-center justify-center h-7 w-7 shrink-0 rounded-md text-zinc-500 hover:text-[#0F1115] hover:bg-zinc-100 transition-colors cursor-pointer"
                                            >
                                                <MoreHorizontal
                                                    class="w-4 h-4"
                                                />
                                            </button>
                                        </DropdownMenuTrigger>

                                        <DropdownMenuContent
                                            align="end"
                                            class="w-48 bg-white border-zinc-200/90 shadow-lg rounded-xl p-1"
                                        >
                                            <DropdownMenuItem
                                                @click="openDetailModal(member)"
                                                class="text-xs font-medium text-[#0F1115] rounded-lg px-2.5 py-2 gap-2 cursor-pointer"
                                            >
                                                <Eye
                                                    class="w-3.5 h-3.5 text-zinc-500"
                                                />
                                                <span>View Details</span>
                                            </DropdownMenuItem>

                                            <DropdownMenuSeparator
                                                class="bg-zinc-100 my-1"
                                            />

                                            <DropdownMenuSeparator
                                                class="bg-zinc-100 my-1"
                                            />

                                            <DropdownMenuLabel
                                                class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-zinc-400 flex items-center justify-between"
                                            >
                                                <span
                                                    >Validity Adjustments</span
                                                >
                                                <span
                                                    v-if="
                                                        !canAdjustMemberDays(
                                                            member,
                                                        )
                                                    "
                                                    class="inline-flex items-center gap-1 text-[9px] font-semibold normal-case tracking-normal text-[#F8313B]"
                                                >
                                                    <Lock class="w-2.5 h-2.5" />
                                                    <span>Locked</span>
                                                </span>
                                            </DropdownMenuLabel>

                                            <p
                                                v-if="
                                                    !canAdjustMemberDays(member)
                                                "
                                                class="px-2.5 pb-1.5 text-[10px] leading-tight text-zinc-500"
                                            >
                                                Locked until membership is
                                                active and renewed.
                                            </p>

                                            <DropdownMenuItem
                                                :disabled="
                                                    !canAdjustMemberDays(
                                                        member,
                                                    ) ||
                                                    adjustingMemberId ===
                                                        member.id
                                                "
                                                @click="
                                                    handleDayAdjustment(
                                                        member.id,
                                                        1,
                                                        member,
                                                    )
                                                "
                                                :class="[
                                                    'text-xs font-medium rounded-lg px-2.5 py-2 gap-2',
                                                    !canAdjustMemberDays(member)
                                                        ? 'text-zinc-400 opacity-50 cursor-not-allowed'
                                                        : 'text-[#0F1115] cursor-pointer',
                                                ]"
                                            >
                                                <CalendarPlus
                                                    :class="[
                                                        'w-3.5 h-3.5 shrink-0',
                                                        !canAdjustMemberDays(
                                                            member,
                                                        )
                                                            ? 'text-zinc-400'
                                                            : 'text-emerald-600',
                                                    ]"
                                                />
                                                <span>Add 1 Day (+1d)</span>
                                            </DropdownMenuItem>

                                            <DropdownMenuItem
                                                :disabled="
                                                    !canAdjustMemberDays(
                                                        member,
                                                    ) ||
                                                    adjustingMemberId ===
                                                        member.id
                                                "
                                                @click="
                                                    handleDayAdjustment(
                                                        member.id,
                                                        -1,
                                                        member,
                                                    )
                                                "
                                                :class="[
                                                    'text-xs font-medium rounded-lg px-2.5 py-2 gap-2',
                                                    !canAdjustMemberDays(member)
                                                        ? 'text-zinc-400 opacity-50 cursor-not-allowed'
                                                        : 'text-[#F8313B] focus:text-[#F8313B] cursor-pointer',
                                                ]"
                                            >
                                                <CalendarMinus
                                                    :class="[
                                                        'w-3.5 h-3.5 shrink-0',
                                                        !canAdjustMemberDays(
                                                            member,
                                                        )
                                                            ? 'text-zinc-400'
                                                            : '',
                                                    ]"
                                                />
                                                <span
                                                    >Subtract 1 Day (-1d)</span
                                                >
                                            </DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </Table>
            </div>

            <!-- Pagination Footer -->
            <div
                class="flex flex-col sm:flex-row items-center justify-between px-5 py-3.5 bg-zinc-50/60 border-t border-zinc-200/80 gap-3"
            >
                <div
                    class="text-[11px] text-zinc-500 font-medium tabular-nums order-2 sm:order-1"
                >
                    Showing
                    <span class="text-[#0F1115] font-semibold">{{
                        rangeStart
                    }}</span>
                    to
                    <span class="text-[#0F1115] font-semibold">{{
                        rangeEnd
                    }}</span>
                    of
                    <span class="text-[#0F1115] font-semibold">{{
                        totalItems
                    }}</span>
                    entries
                </div>

                <div
                    class="flex items-center gap-1.5 order-1 sm:order-2 w-full sm:w-auto justify-end"
                >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="prevPage"
                        :disabled="currentPage === 1 || memberStore.loading"
                        class="h-8 px-2.5 rounded-lg border-zinc-200/90 bg-white text-xs font-semibold text-zinc-700 gap-1 cursor-pointer"
                    >
                        <ChevronLeft class="w-3.5 h-3.5" />
                        <span>Prev</span>
                    </Button>

                    <div class="hidden md:flex items-center gap-1">
                        <button
                            v-if="visiblePages[0] > 1"
                            type="button"
                            @click="goToPage(1)"
                            :disabled="memberStore.loading"
                            class="w-8 h-8 rounded-lg text-xs font-semibold border bg-white text-zinc-600 border-zinc-200 hover:bg-zinc-50 disabled:opacity-50 tabular-nums cursor-pointer"
                        >
                            1
                        </button>

                        <span
                            v-if="visiblePages[0] > 2"
                            class="text-zinc-400 text-xs px-1"
                            >...</span
                        >

                        <button
                            v-for="page in visiblePages"
                            :key="page"
                            type="button"
                            @click="goToPage(page)"
                            :disabled="memberStore.loading"
                            :class="[
                                'w-8 h-8 rounded-lg text-xs font-semibold border transition-colors tabular-nums cursor-pointer',
                                currentPage === page
                                    ? 'bg-[#F8313B] text-white border-[#F8313B]'
                                    : 'bg-white text-zinc-600 border-zinc-200 hover:bg-zinc-50 disabled:opacity-50',
                            ]"
                        >
                            {{ page }}
                        </button>

                        <span
                            v-if="
                                visiblePages[visiblePages.length - 1] <
                                lastPage - 1
                            "
                            class="text-zinc-400 text-xs px-1"
                            >...</span
                        >

                        <button
                            v-if="
                                visiblePages[visiblePages.length - 1] < lastPage
                            "
                            type="button"
                            @click="goToPage(lastPage)"
                            :disabled="memberStore.loading"
                            class="w-8 h-8 rounded-lg text-xs font-semibold border bg-white text-zinc-600 border-zinc-200 hover:bg-zinc-50 disabled:opacity-50 tabular-nums cursor-pointer"
                        >
                            {{ lastPage }}
                        </button>
                    </div>

                    <span
                        class="text-xs font-medium text-zinc-500 md:hidden px-2 tabular-nums"
                    >
                        Page {{ currentPage }} of {{ lastPage }}
                    </span>

                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        @click="nextPage"
                        :disabled="
                            currentPage === lastPage || memberStore.loading
                        "
                        class="h-8 px-2.5 rounded-lg border-zinc-200/90 bg-white text-xs font-semibold text-zinc-700 gap-1 cursor-pointer"
                    >
                        <span>Next</span>
                        <ChevronRight class="w-3.5 h-3.5" />
                    </Button>
                </div>
            </div>
        </Card>

        <!-- Member Detail Card Dialog (with Renew, Edit, and QR Actions) -->
        <MemberDetailModal
            v-model:open="isDetailModalOpen"
            :member="selectedMember"
            :loading="memberStore.loading"
            @renew="handleDetailRenew"
            @edit="handleDetailEdit"
            @open-qr="handleDetailOpenQr"
        />

        <!-- Register / Edit Member Shadcn Dialog Modal -->
        <MemberFormModal
            v-model:open="isMemberModalOpen"
            :is-editing="isEditing"
            :initial-data="memberForm"
            :loading="memberStore.loading"
            :errors="memberStore.errors"
            :form-error="modalErrorMessage"
            @file-change="handleModalFileChange"
            @submit="handleModalSubmit"
        />

        <!-- QR Badge Modal -->
        <QrBadge
            v-model="showQrModal"
            :member="selectedQrMember"
            :qr-data="memberStore.qrData"
            :is-loading="memberStore.qrLoading"
            :is-emailing="isEmailingQr"
            @print="printQrBadge"
            @email="handleSendQrEmail"
            @regenerate="handleRegenerateQr"
        />
    </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, onUnmounted } from "vue";
import { useMemberStore } from "@/stores/memberStore";
import { useAuthStore } from "@/stores/auth";
import debounce from "lodash.debounce";
import { usePagination } from "@/composables/usePagination";
import MemberFormModal from "../Components/MemberFormModal.vue";
import { useRoute } from "vue-router";
import { Input } from "@/components/ui/input";
import QrBadge from "../Components/QrBadge.vue";
import StatusBanner from "../Components/StatusBanner.vue";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Skeleton } from "@/components/ui/skeleton";
import MemberDetailModal from "../Components/MemberDetailModal.vue";
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import {
    Search,
    X,
    RotateCcw,
    UserPlus,
    UserCog,
    Users,
    QrCode,
    MoreHorizontal,
    Pencil,
    CalendarPlus,
    CalendarMinus,
    ChevronLeft,
    ChevronRight,
    Eye,
    RefreshCw,
    Lock,
    ShieldAlert,
} from "lucide-vue-next";

// Navigation & stores
const route = useRoute();
const memberStore = useMemberStore();
const authStore = useAuthStore();
const isAdmin = computed(() => authStore.isAdmin);

// Unified StatusBanner state
const banner = ref({
    variant: "error", // "error" | "success" | "warning" | "info"
    title: "",
    message: "",
    triggerKey: 0,
});

const setBanner = (variant, title, message) => {
    banner.value = {
        variant,
        title,
        message,
        triggerKey: banner.value.triggerKey + 1,
    };
};

const clearBanner = () => {
    banner.value.message = "";
};

// Component & modal states
const isEditing = ref(false);
const currentMemberId = ref(null);
const searchQuery = ref("");
const isMemberModalOpen = ref(false);
const adjustingMemberId = ref(null);

// QR Badge Modal States
const showQrModal = ref(false);
const selectedQrMember = ref(null);

// Form/modal feedback state
const modalErrorMessage = ref("");

const hasStoreErrors = computed(() => {
    const errs = memberStore.errors;
    if (!errs) return false;
    const fieldCount = Object.keys(errs.fields || {}).length;
    return Boolean(errs.message || fieldCount > 0);
});

// Status filtering function
const onFilterChange = async () => {
    clearBanner();
    searchQuery.value = "";
    await memberStore.setStatusFilter(memberStore.statusFilter);
};

const handleResetFilters = async () => {
    clearBanner();
    searchQuery.value = "";
    await memberStore.resetFilters();
};

const isDetailModalOpen = ref(false);
const selectedMember = ref(null);

const openDetailModal = (member) => {
    selectedMember.value = member;
    isDetailModalOpen.value = true;
};

const handleDetailRenew = async (memberId) => {
    await handleRenew(memberId);
    isDetailModalOpen.value = false;
};

// ---------------------------------------------------
// Search and Pagination Logic
// ---------------------------------------------------
const loadPage = async (pageNumber, searchKeyword = searchQuery.value) => {
    clearBanner();
    const res = await memberStore.fetchMembers(
        pageNumber,
        memberStore.itemsPerPage,
        searchKeyword,
    );

    if (res && !res.success && !res.aborted) {
        setBanner(
            "error",
            "Load Failed",
            res.message || "Failed to load registry.",
        );
    }
};

// Custom pagination composable setup
const {
    currentPage,
    lastPage,
    totalItems,
    isLoading,
    visiblePages,
    rangeStart,
    rangeEnd,
    prevPage,
    nextPage,
    goToPage,
} = usePagination(memberStore, loadPage);

const debouncedSearch = debounce((targetQuery) => {
    loadPage(1, targetQuery);
}, 500);

watch(searchQuery, (newVal, oldVal) => {
    const currentText = newVal?.trim() || "";
    const previousText = oldVal?.trim() || "";

    if (currentText === previousText) {
        return;
    }

    debouncedSearch(currentText);
});

const statusTabs = [
    { label: "All", value: "" },
    { label: "Active", value: "active" },
    { label: "Expiring Soon", value: "expiring_soon" },
    { label: "Expired", value: "expired" },
];

const selectStatusTab = (value) => {
    memberStore.statusFilter = value;
    onFilterChange();
};

const openCreateModal = () => {
    resetForm();
    isMemberModalOpen.value = true;
};

const openEditModal = (member) => {
    editMember(member);
    isMemberModalOpen.value = true;
};

const handleModalOpenChange = (open) => {
    isMemberModalOpen.value = open;
    if (!open) {
        resetForm();
    }
};

const handleModalFileChange = (file, event) => {
    memberForm.value.photo = file;
    if (typeof handleFileUpload === "function" && event) {
        handleFileUpload(event);
    }
};

const handleModalSubmit = async (formPayload) => {
    memberForm.value = {
        ...memberForm.value,
        ...formPayload,
    };

    const submitted = await submitForm();
    if (submitted && !hasStoreErrors.value) {
        isMemberModalOpen.value = false;
    }
};

const handleDetailEdit = (member) => {
    isDetailModalOpen.value = false;
    openEditModal(member);
};

const handleDetailOpenQr = async (member) => {
    isDetailModalOpen.value = false;
    await openQrModal(member);
};

// ---------------------------------------------------
// Mobile & Email Validation
// ---------------------------------------------------
const phMobileRegex = /^(?:\+63|63|0)?9\d{9}$/;

const isContactNumberValid = computed(() => {
    return phMobileRegex.test(memberForm.value.contact_number || "");
});

const isEmergencyContactValid = computed(() => {
    return phMobileRegex.test(memberForm.value.emergency_contact_number || "");
});

const isContactInfoValid = computed(() => {
    return isContactNumberValid.value && isEmergencyContactValid.value;
});

const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

const isEmailInvalid = computed(() => {
    if (!memberForm.value.email) return false;
    return !emailRegex.test(memberForm.value.email);
});

// ---------------------------------------------------
// Form States
// ---------------------------------------------------
const initialState = {
    first_name: "",
    last_name: "",
    contact_number: "",
    emergency_contact_number: "",
    email: "",
    address: "",
    date_of_birth: "",
    gender: "",
    photo: null,
};

const memberForm = ref({ ...initialState });

const resetForm = () => {
    isEditing.value = false;
    currentMemberId.value = null;
    memberForm.value = { ...initialState };
    modalErrorMessage.value = "";
    memberStore.errors = null;
};

const editMember = (member) => {
    isEditing.value = true;
    currentMemberId.value = member.id;
    modalErrorMessage.value = "";
    memberStore.errors = null;

    const rawBirthDate = member.date_of_birth
        ? member.date_of_birth.substring(0, 10)
        : "";

    memberForm.value = {
        first_name: member.first_name,
        last_name: member.last_name,
        contact_number: member.contact_number,
        emergency_contact_number: member.emergency_contact_number,
        email: member.email,
        address: member.address,
        date_of_birth: rawBirthDate,
        gender: member.gender,
        photo: null,
    };
};

// ---------------------------------------------------
// Photo Handling
// ---------------------------------------------------
const handleFileUpload = (event) => {
    if (event.target.files?.length > 0) {
        memberForm.value.photo = event.target.files[0];
    }
};

// ---------------------------------------------------
// Form Submission
// ---------------------------------------------------
const submitForm = async () => {
    if (memberStore.loading) return false;

    clearBanner();
    modalErrorMessage.value = "";

    if (!isContactInfoValid.value) {
        modalErrorMessage.value =
            "Please provide valid Philippine mobile numbers.";
        return false;
    }

    const form = memberForm.value;
    const hasNewPhoto = form.photo instanceof File;
    const data = new FormData();

    Object.entries(form).forEach(([key, value]) => {
        if (value === null || value === undefined) return;
        if (key === "photo") return;
        if (key === "photo_url" && hasNewPhoto) return;
        if (key === "_method") return;

        data.append(key, value);
    });

    if (hasNewPhoto) {
        data.append("photo", form.photo);
    }

    const wasEditing = isEditing.value;
    const targetId = currentMemberId.value;

    if (wasEditing) {
        data.append("_method", "PUT");
    }

    const result = wasEditing
        ? await memberStore.updateMember(targetId, data)
        : await memberStore.addMember(data);

    if (result && result.success) {
        setBanner(
            "success",
            wasEditing ? "Member Updated" : "Member Added",
            result.message ||
                (wasEditing
                    ? "Member updated successfully!"
                    : "Member added successfully!"),
        );
        resetForm();
        await loadPage(currentPage.value);
        return true;
    }

    modalErrorMessage.value =
        result?.message ||
        memberStore.errors?.message ||
        "Action failed. Double-check backend validation schemas.";
    return false;
};

// ---------------------------------------------------
// Member Additional Operations
// ---------------------------------------------------
const handleRenew = async (id) => {
    if (!confirm("Confirm membership extension by 30 days?")) return;

    clearBanner();
    const res = await memberStore.renewMember(id);
    if (res.success) {
        setBanner(
            "success",
            "Membership Renewed",
            res.message || "Membership renewed successfully!",
        );
    } else {
        setBanner("error", "Renewal Failed", res.message || "Renewal failed.");
    }
};

const handleDayAdjustment = async (id, days, member = null) => {
    clearBanner();

    if (!isAdmin.value) {
        setBanner(
            "error",
            "Access Restricted",
            "Unauthorized. Admin access is required to adjust membership days.",
        );
        return;
    }

    if (member && !isMemberActiveForAdjustment(member)) {
        setBanner(
            "error",
            "Adjustment Locked",
            getAdjustmentLockReason(member),
        );
        return;
    }

    adjustingMemberId.value = id;
    try {
        const res = await memberStore.adjustMemberDays(id, days);
        if (!res.success) {
            const title =
                res.status === 403
                    ? "Access Restricted"
                    : res.status === 422
                      ? "Adjustment Locked"
                      : "Update Failed";
            setBanner(
                "error",
                title,
                res.message || "Unable to adjust membership days.",
            );
            return;
        }
        setBanner(
            "success",
            "Membership Updated",
            res.message || `Membership period adjusted by ${days} day(s).`,
        );
    } finally {
        adjustingMemberId.value = null;
    }
};

const isExpired = (endDateString) => {
    if (!endDateString) return false;
    return new Date() > new Date(endDateString);
};

const formatDate = (dateString) => {
    if (!dateString) return "N/A";
    const date = new Date(dateString);
    return isNaN(date.getTime())
        ? "N/A"
        : date.toLocaleDateString(undefined, {
              year: "numeric",
              month: "short",
              day: "numeric",
          });
};

const isMemberActiveForAdjustment = (member) => {
    if (!member) return false;
    if (member.is_active === false) return false;
    if (isExpired(member.membership_end)) return false;
    return true;
};

const getAdjustmentLockReason = (member) => {
    if (!isMemberActiveForAdjustment(member)) {
        return "Adjustment is locked. Days cannot be adjusted until the membership is renewed.";
    }
    return "";
};

const canAdjustMemberDays = (member) => {
    if (!isAdmin.value || !member) return false;
    return Boolean(member.is_active) && !isExpired(member.membership_end);
};

// Open Modal & Fetch QR Code
const openQrModal = async (member) => {
    selectedQrMember.value = member;
    showQrModal.value = true;
    await memberStore.fetchMemberQrCode(member.id);
};

// Close Modal & Clear State
const closeQrModal = () => {
    showQrModal.value = false;
    selectedQrMember.value = null;
    memberStore.clearQrData();
};

// Regenerate QR Token Handler
const handleRegenerateQr = async () => {
    if (!selectedQrMember.value) return;

    const confirmed = confirm(
        "Regenerating this QR code will invalidate any existing printed pass. Proceed?",
    );
    if (!confirmed) return;

    clearBanner();
    const res = await memberStore.regenerateMemberQrToken(
        selectedQrMember.value.id,
    );
    if (res.success) {
        selectedQrMember.value = res.data || selectedQrMember.value;
        setBanner(
            "success",
            "QR Code Regenerated",
            res.message || "QR token regenerated.",
        );
    } else {
        setBanner(
            "error",
            "Regeneration Failed",
            res.message || "Failed to regenerate QR token.",
        );
    }
};

// Print Badge Handler
const printQrBadge = () => {
    const badgeElement = document.getElementById("printable-qr-badge");
    if (!badgeElement) return;

    const printWindow = window.open("", "_blank", "width=600,height=600");
    if (!printWindow) {
        setBanner(
            "warning",
            "Popup Blocked",
            "Allow pop-ups in your browser to print the QR badge.",
        );
        return;
    }

    printWindow.document.write(`
        <html>
            <head>
                <title>Print QR Badge - ${selectedQrMember.value?.first_name || "Member"}</title>
                <style>
                    body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
                    .badge { text-align: center; border: 1px solid #ccc; padding: 20px; border-radius: 8px; }
                    svg { width: 200px; height: 200px; }
                </style>
            </head>
            <body>
                <div class="badge">
                    <h2>${selectedQrMember.value?.first_name} ${selectedQrMember.value?.last_name}</h2>
                    ${badgeElement.innerHTML}
                </div>
            </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
};

// QR code email sending function
const handleSendQrEmail = async () => {
    if (!selectedQrMember.value) return;

    clearBanner();
    const res = await memberStore.sendQrCodeEmail(selectedQrMember.value.id);

    if (res.success) {
        setBanner(
            "success",
            "QR Email Queued",
            res.message || "QR Code email has been queued for sending.",
        );
    } else {
        setBanner(
            "error",
            "Email Failed",
            res.message || "Failed to queue QR Code email.",
        );
    }
};

// ---------------------------------------------------
// Mounting Guards
// ---------------------------------------------------
onMounted(async () => {
    if (route.query.filter) {
        memberStore.statusFilter = route.query.filter;
    }

    await loadPage(currentPage.value, searchQuery.value.trim() || "");
});

onUnmounted(() => {
    debouncedSearch.cancel();
    if (memberStore.currentAbortController) {
        memberStore.currentAbortController.abort();
    }
});
</script>
