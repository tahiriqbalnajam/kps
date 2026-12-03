<template>
  <div class="app-container">
    <FilterBar>
      <span class="fb-note">{{ total }} subjects</span>
      <template #actions>
        <el-button type="primary" icon="Plus" @click="editnow = true">Add subject</el-button>
      </template>
    </FilterBar>
    <el-card shadow="never" class="table-card">
      <el-table
        :data="list"
        style="width: 100%"
      >
        <el-table-column label="ID" prop="id" />
        <el-table-column label="Title" prop="title" />
        <el-table-column align="right">
          <template #header>
            <el-input ref="search" v-model="query.keyword" size="mini" placeholder="Type to search" v-on:input="debounceInput" />
          </template>
          <template #default="scope">
            <el-button
              size="mini"
              @click="handleEdit(scope.row.id)"
            >Edit</el-button>
            <el-button
              size="mini"
              type="danger"
              @click="handleDelete(scope.row.id, scope.row.title)"
            >Delete</el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-pagination
        v-show="total>0"
        v-model:current-page="query.page"
        v-model:page-size="query.limit"
        :page-sizes="[10, 15, 20, 30, 50, 100]"
        :disabled="disabled"
        background
        layout="total, sizes, prev, pager, next, jumper"
        :total="total"
        @size-change="handleSizeChange"
        @current-change="handleCurrentChange"
      />
    </el-card>
    <el-drawer
      title="Edit Subject"
      v-model="editnow"
      direction="rtl"
      custom-class="demo-drawer"
      ref="drawer"
    >
      <div class="demo-drawer__content">
        <el-form :model="subject">
          <el-form-item label="Subject Title" :label-width="formLabelWidth">
            <el-input v-model="subject.title" autocomplete="off" />
          </el-form-item>
        </el-form>
        <div class="demo-drawer__footer">
          <el-button @click="editnow = false">Cancel</el-button>
          <el-button type="primary" :loading="loading" @click="onSubmit">{{ loading ? 'Submitting ...' : 'Submit' }}</el-button>
        </div>
      </div>
    </el-drawer>
  </div>
</template>
<script>
import Pagination from '@/components/Pagination/index.vue';
import Resource from '@/api/resource';
import { debounce } from 'lodash';
const subjectsPro = new Resource('subjects');
export default {
  name: '',
  components: { Pagination },
  directives: { },
  data() {
    return {
      list: null,
      search: '',
      total: 0,
      loading: false,
      downloading: false,
      editnow: false,
      formLabelWidth: '250',
      subject: {
        id: '',
        title: '',
      },
      resetsubject: {
        id: '',
        title: '',
      },
      query: {
        page: 1,
        limit: 15,
        keyword: '',
        role: '',
      },
    };
  },
  computed: {
  },
  created() {
    this.getList();
  },
  methods: {
    debounceInput: debounce(function (e) {
      this.getList();
    }, 500),
    async handleSizeChange (val) {
      this.query.limit = val
      await this.getList()
    },
    async handleCurrentChange (val) {
      this.query.page = val
      await this.getList()
    },
    async getList() {
      const { data } = await subjectsPro.list(this.query);
      this.list = data.subjects.data;
      this.total = data.subjects.total;
    },
    async search_data() {
      await this.getList();
    },
    async handleEdit(id) {
      const { data } = await subjectsPro.get(id);
      this.subject = data.subject;
      this.editnow = true;
    },
    async handleDelete(id, title) {
      this.$confirm('Do you really want to delete?', 'Warning', {
        confirmButtonText: 'OK',
        cancelButtonText: 'Cancel',
        type: 'warning'
      }).then(async () => {
        try {
          await subjectsPro.destroy(id);
          this.getList();
          this.$message({ type: 'success', message: title + ' deleted successfully' });
        } catch (error) {
          const msg = error.response?.data?.error || 'Delete failed';
          this.$message({ type: 'error', message: msg });
        }
      });
    },
    async onSubmit() {
      this.loading = true;
      if (this.subject.id !== '') {
        await subjectsPro.update(this.subject.id, this.subject);
        this.editnow = false;
        this.subject = { ...this.resetsubject }
        this.getList();
      } else {
        await subjectsPro.store(this.subject);
        this.subject = { ...this.resetsubject }
        this.getList();
      }
      this.loading = false;
      this.editnow = false;
    },
  },
};
</script>
<style  scoped>
  .el-drawer__body {
    flex: 1;
    padding: 20px;
  }
  .demo-drawer__content {
    display: flex;
    flex-direction: column;
    height: 100%;
    padding: 20px;
  }
</style>