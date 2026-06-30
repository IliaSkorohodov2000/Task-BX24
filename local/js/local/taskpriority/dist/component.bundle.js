/* eslint-disable */
(function (exports) {
	'use strict';

	var TaskPriorityComponent = {
	  props: {
	    initTasks: {
	      type: Array,
	      "default": function _default() {
	        return [];
	      }
	    },
	    initHistory: {
	      type: Array,
	      "default": function _default() {
	        return [];
	      }
	    },
	    ufCode: {
	      type: String,
	      "default": 'UF_PRIORITY'
	    },
	    hlblockId: {
	      type: Number,
	      "default": 0
	    },
	    tasksLimit: {
	      type: Number,
	      "default": 20
	    },
	    historyLimit: {
	      type: Number,
	      "default": 10
	    },
	    apiUrl: {
	      type: String,
	      "default": '/api/task/priority/change/'
	    }
	  },
	  data: function data() {
	    return {
	      tasks: this.initTasks.slice(),
	      history: this.initHistory.slice(),
	      loading: false,
	      error: null
	    };
	  },
	  computed: {
	    hasHistory: function hasHistory() {
	      return this.history.length > 0;
	    }
	  },
	  methods: {
	    changePriority: function changePriority(taskId, direction) {
	      var _this = this;
	      this.loading = true;
	      this.error = null;
	      var data = new URLSearchParams();
	      data.append('taskId', taskId);
	      data.append('direction', direction);
	      data.append('ufCode', this.ufCode);
	      data.append('hlblockId', this.hlblockId);
	      data.append('tasksLimit', this.tasksLimit);
	      data.append('historyLimit', this.historyLimit);
	      data.append('sessid', BX.bitrix_sessid());
	      fetch(this.apiUrl, {
	        method: 'POST',
	        body: data
	      }).then(function (r) {
	        return r.json();
	      }).then(function (response) {
	        if (response.status === 'success') {
	          _this.tasks = response.data.tasks;
	          _this.history = response.data.history;
	        } else {
	          _this.error = response.message || _this.$Bitrix.Loc.getMessage('TASK_PRIORITY_ERROR_CHANGE');
	        }
	      })["catch"](function () {
	        _this.error = _this.$Bitrix.Loc.getMessage('TASK_PRIORITY_ERROR_CHANGE');
	      })["finally"](function () {
	        _this.loading = false;
	      });
	    }
	  },
	  template: "\n\t\t<div>\n\t\t\t<h3>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HEADING')}}</h3>\n\n\t\t\t<div v-if=\"error\" class=\"alert alert-danger\">{{ error }}</div>\n\n\t\t\t<table class=\"table table-bordered table-hover\">\n\t\t\t\t<thead>\n\t\t\t\t\t<tr>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_TITLE')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_DATE')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_RESPONSIBLE')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_CREATOR')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_PRIORITY')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_ACTIONS')}}</th>\n\t\t\t\t\t</tr>\n\t\t\t\t</thead>\n\t\t\t\t<tbody>\n\t\t\t\t\t<tr v-if=\"!tasks.length\">\n\t\t\t\t\t\t<td colspan=\"6\">{{$Bitrix.Loc.getMessage('TASK_PRIORITY_NO_TASKS')}}</td>\n\t\t\t\t\t</tr>\n\t\t\t\t\t<tr v-for=\"task in tasks\" :key=\"task.ID\">\n\t\t\t\t\t\t<td>{{ task.TITLE }}</td>\n\t\t\t\t\t\t<td>{{ task.CREATED_DATE }}</td>\n\t\t\t\t\t\t<td>{{ task.RESPONSIBLE_FULL }}</td>\n\t\t\t\t\t\t<td>{{ task.CREATOR_FULL }}</td>\n\t\t\t\t\t\t<td>{{ task.UF_PRIORITY }}</td>\n\t\t\t\t\t\t<td>\n\t\t\t\t\t\t\t<button class=\"btn btn-success\"\n\t\t\t\t\t\t\t\t:disabled=\"loading\"\n\t\t\t\t\t\t\t\t@click=\"changePriority(task.ID, 'up')\">\n\t\t\t\t\t\t\t\t{{$Bitrix.Loc.getMessage('TASK_PRIORITY_UP')}}\n\t\t\t\t\t\t\t</button>\n\t\t\t\t\t\t\t<button class=\"btn btn-danger\"\n\t\t\t\t\t\t\t\t:disabled=\"loading\"\n\t\t\t\t\t\t\t\t@click=\"changePriority(task.ID, 'down')\">\n\t\t\t\t\t\t\t\t{{$Bitrix.Loc.getMessage('TASK_PRIORITY_DOWN')}}\n\t\t\t\t\t\t\t</button>\n\t\t\t\t\t\t</td>\n\t\t\t\t\t</tr>\n\t\t\t\t</tbody>\n\t\t\t</table>\n\n\t\t\t<h3 v-if=\"hasHistory\">{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_HEADING')}}</h3>\n\t\t\t<table class=\"table table-bordered table-hover\" v-if=\"hasHistory\">\n\t\t\t\t<thead>\n\t\t\t\t\t<tr>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_TASK')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_USER')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_OLD')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_NEW')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_DIRECTION')}}</th>\n\t\t\t\t\t\t<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_DATE')}}</th>\n\t\t\t\t\t</tr>\n\t\t\t\t</thead>\n\t\t\t\t<tbody>\n\t\t\t\t\t<tr v-for=\"h in history\" :key=\"h.ID\">\n\t\t\t\t\t\t<td>{{ h.TASK_TITLE }}</td>\n\t\t\t\t\t\t<td>{{ h.USER_NAME }} {{ h.USER_LAST_NAME }}</td>\n\t\t\t\t\t\t<td>{{ h.UF_OLD_VALUE }}</td>\n\t\t\t\t\t\t<td>{{ h.UF_NEW_VALUE }}</td>\n\t\t\t\t\t\t<td>{{ h.UF_DIRECTION }}</td>\n\t\t\t\t\t\t<td>{{ h.UF_CREATED_AT }}</td>\n\t\t\t\t\t</tr>\n\t\t\t\t</tbody>\n\t\t\t</table>\n\t\t</div>\n\t"
	};

	exports.TaskPriorityComponent = TaskPriorityComponent;

}((this.BX = this.BX || {})));
//# sourceMappingURL=component.bundle.js.map
