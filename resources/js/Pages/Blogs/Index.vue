<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    blogs: {
        type: Array,
        default: () => [],
    },
    isCoach: {
        type: Boolean,
        default: false,
    },
});

const user = usePage().props.auth.user;

const showCreateModal = ref(false);
const showEditModal = ref(false);
const editingBlog = ref(null);
const createComponentType = ref('paragraph');
const editComponentType = ref('paragraph');

const getDefaultComponent = (type = 'paragraph') => {
    if (type === 'heading') {
        return { type: 'heading', level: 2, content: '' };
    }

    if (type === 'image') {
        return { type: 'image', url: '', alt: '', caption: '', image_file: null };
    }

    if (type === 'link') {
        return { type: 'link', text: '', url: '' };
    }

    return { type: 'paragraph', content: '' };
};

const normalizeComponents = (components, content = '') => {
    if (Array.isArray(components) && components.length > 0) {
        return components.map((component) => {
            if (component?.type === 'image') {
                return {
                    type: 'image',
                    url: component.url ?? '',
                    alt: component.alt ?? '',
                    caption: component.caption ?? '',
                    image_file: null,
                };
            }

            if (component?.type === 'heading') {
                return {
                    type: 'heading',
                    level: component.level ?? 2,
                    content: component.content ?? '',
                };
            }

            if (component?.type === 'link') {
                return {
                    type: 'link',
                    text: component.text ?? '',
                    url: component.url ?? '',
                };
            }

            return {
                type: 'paragraph',
                content: component?.content ?? '',
            };
        });
    }

    if (content && content.trim()) {
        return [{ type: 'paragraph', content }];
    }

    return [getDefaultComponent()];
};

const extractContent = (components, excerpt = '') => {
    const text = (components ?? [])
        .map((component) => component.content || component.text || component.caption || '')
        .map((value) => (typeof value === 'string' ? value.trim() : ''))
        .filter((value) => value.length > 0)
        .join('\n\n');

    return text || excerpt || 'Blog post';
};

const estimateReadTime = (content) => {
    if (!content || !content.trim()) {
        return 1;
    }

    return Math.max(1, Math.ceil(content.trim().split(/\s+/).length / 200));
};

const addComponent = (form, type) => {
    form.components.push(getDefaultComponent(type));
};

const handleComponentImageFileChange = (event, component) => {
    const [file] = event.target.files || [];
    component.image_file = file ?? null;
};

const removeComponent = (form, index) => {
    form.components.splice(index, 1);

    if (form.components.length === 0) {
        form.components.push(getDefaultComponent());
    }
};

const createForm = useForm({
    title: '',
    excerpt: '',
    content: '',
    cover_image: '',
    cover_image_file: null,
    read_time: 1,
    components: [getDefaultComponent()],
});

const editForm = useForm({
    title: '',
    excerpt: '',
    content: '',
    cover_image: '',
    cover_image_file: null,
    read_time: 1,
    components: [getDefaultComponent()],
});

const pendingBlogs = computed(() => props.blogs.filter((blog) => blog.status === 'pending'));
const approvedBlogs = computed(() => props.blogs.filter((blog) => blog.status === 'approved'));
const rejectedBlogs = computed(() => props.blogs.filter((blog) => blog.status === 'rejected'));

const canEdit = (blog) => {
    if (props.isCoach) {
        return true;
    }

    return blog.user_id === user.id && blog.status !== 'approved';
};

const canDelete = canEdit;

const openEdit = (blog) => {
    editingBlog.value = blog;
    editForm.title = blog.title;
    editForm.excerpt = blog.excerpt ?? '';
    editForm.content = blog.content ?? '';
    editForm.cover_image = blog.cover_image ?? blog.image_path ?? '';
    editForm.cover_image_file = null;
    editForm.read_time = blog.read_time ?? estimateReadTime(blog.content ?? blog.excerpt ?? '');
    editForm.components = normalizeComponents(blog.components, blog.content ?? '');
    showEditModal.value = true;
};

const handleCoverFileChange = (event, form) => {
    const [file] = event.target.files || [];
    form.cover_image_file = file ?? null;
};

const resetCreateForm = () => {
    createForm.reset();
    createForm.cover_image_file = null;
    createForm.read_time = 1;
    createForm.components = [getDefaultComponent()];
};

const submitCreate = () => {
    createForm.content = extractContent(createForm.components, createForm.excerpt);

    if (!createForm.read_time || Number(createForm.read_time) < 1) {
        createForm.read_time = estimateReadTime(createForm.content);
    }

    createForm.post(route('blogs.store'), {
        forceFormData: true,
        onSuccess: () => {
            resetCreateForm();
            showCreateModal.value = false;
        },
    });
};

const submitEdit = () => {
    if (!editingBlog.value) {
        return;
    }

    editForm.content = extractContent(editForm.components, editForm.excerpt);

    if (!editForm.read_time || Number(editForm.read_time) < 1) {
        editForm.read_time = estimateReadTime(editForm.content);
    }

    editForm.put(route('blogs.update', editingBlog.value.id), {
        forceFormData: true,
        onSuccess: () => {
            showEditModal.value = false;
            editingBlog.value = null;
        },
    });
};

const approveBlog = (blog) => {
    editForm.put(route('blogs.approve', blog.id), {
        preserveScroll: true,
    });
};

const rejectBlog = (blog) => {
    editForm.put(route('blogs.reject', blog.id), {
        preserveScroll: true,
    });
};

const deleteBlog = (blog) => {
    editForm.delete(route('blogs.destroy', blog.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Posts" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Team Posts</h2>
            </div>
        </template>

        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="isCoach" class="rounded-lg bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-gray-900">Pending Approval</h3>
                    <div v-if="pendingBlogs.length" class="space-y-3">
                        <div
                            v-for="blog in pendingBlogs"
                            :key="blog.id"
                            class="rounded-md border border-amber-200 bg-amber-50 p-4"
                        >
                            <p class="font-semibold text-gray-900">{{ blog.title }}</p>
                            <p class="mt-1 text-sm text-gray-700">By {{ blog.author?.name }} · {{ new Date(blog.created_at).toLocaleString() }}</p>
                            <p class="mt-2 text-sm text-gray-700">{{ blog.excerpt || blog.content.slice(0, 180) + '...' }}</p>
                            <div class="mt-3 flex gap-2">
                                <PrimaryButton @click="approveBlog(blog)">Approve</PrimaryButton>
                                <SecondaryButton @click="rejectBlog(blog)">Reject</SecondaryButton>
                                <SecondaryButton @click="openEdit(blog)">Edit</SecondaryButton>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-500">No pending blog posts.</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-gray-900">Published Posts</h3>
                    <div v-if="approvedBlogs.length" class="space-y-4">
                        <article
                            v-for="blog in approvedBlogs"
                            :id="`blog-${blog.id}`"
                            :key="blog.id"
                            class="rounded-md border border-gray-200 p-4"
                        >
                            <h4 class="text-lg font-bold text-gray-900">{{ blog.title }}</h4>
                            <p class="mt-1 text-sm text-gray-600">
                                By {{ blog.author?.name }}
                                <span v-if="blog.approved_at"> · Approved {{ new Date(blog.approved_at).toLocaleString() }}</span>
                                <span v-if="blog.read_time"> · {{ blog.read_time }} min read</span>
                            </p>
                            <img
                                v-if="blog.cover_image"
                                :src="blog.cover_image"
                                :alt="blog.title"
                                class="mt-3 h-48 w-full rounded-md object-cover"
                            >
                            <p v-if="blog.excerpt" class="mt-2 text-sm font-medium text-gray-700">{{ blog.excerpt }}</p>
                            <p class="mt-2 whitespace-pre-wrap text-sm text-gray-800">{{ blog.content }}</p>
                            <div class="mt-3 flex flex-wrap gap-2" v-if="canEdit(blog)">
                                <SecondaryButton @click="openEdit(blog)">Edit</SecondaryButton>
                                <DangerButton @click="deleteBlog(blog)">Delete</DangerButton>
                                <Link
                                    :href="route('blog.public.show', blog.id)"
                                    class="inline-flex items-center rounded-md border border-gray-300 px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-100"
                                >
                                    Preview
                                </Link>
                            </div>
                        </article>
                    </div>
                    <p v-else class="text-sm text-gray-500">No approved posts yet.</p>
                </div>

                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-lg font-semibold text-gray-900">Rejected Posts</h3>
                    <div v-if="rejectedBlogs.length" class="space-y-3">
                        <div
                            v-for="blog in rejectedBlogs"
                            :key="blog.id"
                            class="rounded-md border border-red-200 bg-red-50 p-4"
                        >
                            <p class="font-semibold text-gray-900">{{ blog.title }}</p>
                            <p class="mt-1 text-sm text-gray-700">By {{ blog.author?.name }}</p>
                            <div class="mt-3 flex gap-2" v-if="canEdit(blog)">
                                <SecondaryButton @click="openEdit(blog)">Edit & Resubmit</SecondaryButton>
                                <DangerButton @click="deleteBlog(blog)">Delete</DangerButton>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-500">No rejected posts.</p>
                </div>
            </div>
        </div>

        <Modal :show="showCreateModal" @close="showCreateModal = false" max-width="2xl">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900">Create Post</h3>
                <p class="mt-1 text-sm text-gray-500">Player posts require coach approval before appearing on homepage.</p>

                <form class="mt-4 space-y-4" @submit.prevent="submitCreate">
                    <div>
                        <InputLabel for="create-title" value="Title" />
                        <TextInput id="create-title" v-model="createForm.title" class="mt-1 block w-full" required />
                        <InputError class="mt-1" :message="createForm.errors.title" />
                    </div>
                    <div>
                        <InputLabel for="create-excerpt" value="Excerpt" />
                        <TextInput id="create-excerpt" v-model="createForm.excerpt" class="mt-1 block w-full" />
                        <InputError class="mt-1" :message="createForm.errors.excerpt" />
                    </div>
                    <div>
                        <InputLabel for="create-cover-image" value="Cover Image URL (optional)" />
                        <TextInput id="create-cover-image" v-model="createForm.cover_image" class="mt-1 block w-full" placeholder="https://images.unsplash.com/..." />
                        <InputError class="mt-1" :message="createForm.errors.cover_image" />
                    </div>
                    <div>
                        <InputLabel for="create-cover-upload" value="Or Upload Cover Image" />
                        <input
                            id="create-cover-upload"
                            type="file"
                            accept="image/*"
                            class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                            @change="handleCoverFileChange($event, createForm)"
                        >
                        <InputError class="mt-1" :message="createForm.errors.cover_image_file" />
                    </div>
                    <div>
                        <InputLabel for="create-read-time" value="Read Time (minutes)" />
                        <TextInput id="create-read-time" v-model="createForm.read_time" type="number" min="1" class="mt-1 block w-full" />
                        <InputError class="mt-1" :message="createForm.errors.read_time" />
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <h4 class="text-sm font-semibold text-gray-900">Blog Components</h4>
                            <div class="flex gap-2">
                                <select v-model="createComponentType" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="heading">Heading</option>
                                    <option value="paragraph">Paragraph</option>
                                    <option value="image">Image</option>
                                    <option value="link">Link</option>
                                </select>
                                <SecondaryButton type="button" @click="addComponent(createForm, createComponentType)">Add</SecondaryButton>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div v-for="(component, index) in createForm.components" :key="`create-${index}`" class="rounded-md border border-gray-200 p-3">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">{{ component.type }}</span>
                                    <button type="button" class="text-xs font-semibold text-red-600" @click="removeComponent(createForm, index)">Remove</button>
                                </div>

                                <template v-if="component.type === 'heading'">
                                    <div class="grid gap-2 sm:grid-cols-3">
                                        <select v-model="component.level" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <option :value="1">H1</option>
                                            <option :value="2">H2</option>
                                            <option :value="3">H3</option>
                                            <option :value="4">H4</option>
                                        </select>
                                        <TextInput v-model="component.content" class="sm:col-span-2" placeholder="Heading text" />
                                    </div>
                                </template>

                                <template v-else-if="component.type === 'paragraph'">
                                    <textarea v-model="component.content" rows="4" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Paragraph content"></textarea>
                                </template>

                                <template v-else-if="component.type === 'image'">
                                    <div class="space-y-2">
                                        <TextInput v-model="component.url" placeholder="Image URL" />
                                        <input
                                            type="file"
                                            accept="image/*"
                                            class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                                            @change="handleComponentImageFileChange($event, component)"
                                        >
                                        <p v-if="component.image_file" class="text-xs text-gray-500">Selected: {{ component.image_file.name }}</p>
                                        <TextInput v-model="component.alt" placeholder="Alt text" />
                                        <TextInput v-model="component.caption" placeholder="Caption (optional)" />
                                    </div>
                                </template>

                                <template v-else-if="component.type === 'link'">
                                    <div class="space-y-2">
                                        <TextInput v-model="component.text" placeholder="Link text" />
                                        <TextInput v-model="component.url" placeholder="https://..." />
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <InputError class="mt-1" :message="createForm.errors.components" />
                    <InputError class="mt-1" :message="createForm.errors.content" />

                    <div class="flex justify-end gap-2">
                        <SecondaryButton type="button" @click="showCreateModal = false">Cancel</SecondaryButton>
                        <PrimaryButton :disabled="createForm.processing">Submit Post</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <Modal :show="showEditModal" @close="showEditModal = false" max-width="2xl">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-900">Edit Post</h3>

                <form class="mt-4 space-y-4" @submit.prevent="submitEdit">
                    <div>
                        <InputLabel for="edit-title" value="Title" />
                        <TextInput id="edit-title" v-model="editForm.title" class="mt-1 block w-full" required />
                        <InputError class="mt-1" :message="editForm.errors.title" />
                    </div>
                    <div>
                        <InputLabel for="edit-excerpt" value="Excerpt" />
                        <TextInput id="edit-excerpt" v-model="editForm.excerpt" class="mt-1 block w-full" />
                        <InputError class="mt-1" :message="editForm.errors.excerpt" />
                    </div>
                    <div>
                        <InputLabel for="edit-cover-image" value="Cover Image URL (optional)" />
                        <TextInput id="edit-cover-image" v-model="editForm.cover_image" class="mt-1 block w-full" placeholder="https://images.unsplash.com/..." />
                        <InputError class="mt-1" :message="editForm.errors.cover_image" />
                    </div>
                    <div>
                        <InputLabel for="edit-cover-upload" value="Or Upload New Cover Image" />
                        <input
                            id="edit-cover-upload"
                            type="file"
                            accept="image/*"
                            class="mt-1 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                            @change="handleCoverFileChange($event, editForm)"
                        >
                        <InputError class="mt-1" :message="editForm.errors.cover_image_file" />
                    </div>
                    <div>
                        <InputLabel for="edit-read-time" value="Read Time (minutes)" />
                        <TextInput id="edit-read-time" v-model="editForm.read_time" type="number" min="1" class="mt-1 block w-full" />
                        <InputError class="mt-1" :message="editForm.errors.read_time" />
                    </div>

                    <div class="rounded-lg border border-gray-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <h4 class="text-sm font-semibold text-gray-900">Blog Components</h4>
                            <div class="flex gap-2">
                                <select v-model="editComponentType" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="heading">Heading</option>
                                    <option value="paragraph">Paragraph</option>
                                    <option value="image">Image</option>
                                    <option value="link">Link</option>
                                </select>
                                <SecondaryButton type="button" @click="addComponent(editForm, editComponentType)">Add</SecondaryButton>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div v-for="(component, index) in editForm.components" :key="`edit-${index}`" class="rounded-md border border-gray-200 p-3">
                                <div class="mb-2 flex items-center justify-between">
                                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">{{ component.type }}</span>
                                    <button type="button" class="text-xs font-semibold text-red-600" @click="removeComponent(editForm, index)">Remove</button>
                                </div>

                                <template v-if="component.type === 'heading'">
                                    <div class="grid gap-2 sm:grid-cols-3">
                                        <select v-model="component.level" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <option :value="1">H1</option>
                                            <option :value="2">H2</option>
                                            <option :value="3">H3</option>
                                            <option :value="4">H4</option>
                                        </select>
                                        <TextInput v-model="component.content" class="sm:col-span-2" placeholder="Heading text" />
                                    </div>
                                </template>

                                <template v-else-if="component.type === 'paragraph'">
                                    <textarea v-model="component.content" rows="4" class="w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Paragraph content"></textarea>
                                </template>

                                <template v-else-if="component.type === 'image'">
                                    <div class="space-y-2">
                                        <TextInput v-model="component.url" placeholder="Image URL" />
                                        <input
                                            type="file"
                                            accept="image/*"
                                            class="block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm"
                                            @change="handleComponentImageFileChange($event, component)"
                                        >
                                        <p v-if="component.image_file" class="text-xs text-gray-500">Selected: {{ component.image_file.name }}</p>
                                        <TextInput v-model="component.alt" placeholder="Alt text" />
                                        <TextInput v-model="component.caption" placeholder="Caption (optional)" />
                                    </div>
                                </template>

                                <template v-else-if="component.type === 'link'">
                                    <div class="space-y-2">
                                        <TextInput v-model="component.text" placeholder="Link text" />
                                        <TextInput v-model="component.url" placeholder="https://..." />
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <InputError class="mt-1" :message="editForm.errors.components" />
                    <InputError class="mt-1" :message="editForm.errors.content" />

                    <div class="flex justify-end gap-2">
                        <SecondaryButton type="button" @click="showEditModal = false">Cancel</SecondaryButton>
                        <PrimaryButton :disabled="editForm.processing">Save Changes</PrimaryButton>
                    </div>
                </form>
            </div>
        </Modal>

        <button
            type="button"
            class="fixed bottom-24 right-5 z-40 inline-flex h-12 w-12 items-center justify-center rounded-full bg-emerald-600 text-2xl font-bold text-white shadow-lg transition hover:bg-emerald-500 sm:bottom-8 sm:right-8"
            @click="showCreateModal = true"
            aria-label="Create post"
            title="Create post"
        >
            +
        </button>
    </AuthenticatedLayout>
</template>
