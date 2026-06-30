import "./component.css";

export const TaskPriorityComponent = {
	props: {
		initTasks: { type: Array, default: () => [] },
		initHistory: { type: Array, default: () => [] },
		ufCode: { type: String, default: 'UF_PRIORITY' },
		hlblockId: { type: Number, default: 0 },
		tasksLimit: { type: Number, default: 20 },
		historyLimit: { type: Number, default: 10 },
		apiUrl: { type: String, default: '/api/task/priority/change/' },
	},

	data()
	{
		return {
			tasks: this.initTasks.slice(),
			history: this.initHistory.slice(),
			loading: false,
			error: null,
		};
	},

	computed: {
		hasHistory()
		{
			return this.history.length > 0;
		},
	},

	methods: {
		changePriority(taskId, direction)
		{
			this.loading = true;
			this.error = null;

			const data = new URLSearchParams();
			data.append('taskId', taskId);
			data.append('direction', direction);
			data.append('ufCode', this.ufCode);
			data.append('hlblockId', this.hlblockId);
			data.append('tasksLimit', this.tasksLimit);
			data.append('historyLimit', this.historyLimit);
			data.append('sessid', BX.bitrix_sessid());

			fetch(this.apiUrl, { method: 'POST', body: data })
				.then(r => r.json())
				.then(response => {
					if (response.status === 'success')
					{
						this.tasks = response.data.tasks;
						this.history = response.data.history;
					}
					else
					{
						this.error = response.message || this.$Bitrix.Loc.getMessage('TASK_PRIORITY_ERROR_CHANGE');
					}
				})
				.catch(() => {
					this.error = this.$Bitrix.Loc.getMessage('TASK_PRIORITY_ERROR_CHANGE');
				})
				.finally(() => {
					this.loading = false;
				});
		},
	},

	template: `
		<div>
			<h3>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HEADING')}}</h3>

			<div v-if="error" class="alert alert-danger">{{ error }}</div>

			<table class="table table-bordered table-hover">
				<thead>
					<tr>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_TITLE')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_DATE')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_RESPONSIBLE')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_CREATOR')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_PRIORITY')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_ACTIONS')}}</th>
					</tr>
				</thead>
				<tbody>
					<tr v-if="!tasks.length">
						<td colspan="6">{{$Bitrix.Loc.getMessage('TASK_PRIORITY_NO_TASKS')}}</td>
					</tr>
					<tr v-for="task in tasks" :key="task.ID">
						<td>{{ task.TITLE }}</td>
						<td>{{ task.CREATED_DATE }}</td>
						<td>{{ task.RESPONSIBLE_FULL }}</td>
						<td>{{ task.CREATOR_FULL }}</td>
						<td>{{ task.UF_PRIORITY }}</td>
						<td>
							<button class="btn btn-success"
								:disabled="loading"
								@click="changePriority(task.ID, 'up')">
								{{$Bitrix.Loc.getMessage('TASK_PRIORITY_UP')}}
							</button>
							<button class="btn btn-danger"
								:disabled="loading"
								@click="changePriority(task.ID, 'down')">
								{{$Bitrix.Loc.getMessage('TASK_PRIORITY_DOWN')}}
							</button>
						</td>
					</tr>
				</tbody>
			</table>

			<h3 v-if="hasHistory">{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_HEADING')}}</h3>
			<table class="table table-bordered table-hover" v-if="hasHistory">
				<thead>
					<tr>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_TASK')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_USER')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_OLD')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_NEW')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_DIRECTION')}}</th>
						<th>{{$Bitrix.Loc.getMessage('TASK_PRIORITY_HISTORY_DATE')}}</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="h in history" :key="h.ID">
						<td>{{ h.TASK_TITLE }}</td>
						<td>{{ h.USER_NAME }} {{ h.USER_LAST_NAME }}</td>
						<td>{{ h.UF_OLD_VALUE }}</td>
						<td>{{ h.UF_NEW_VALUE }}</td>
						<td>{{ h.UF_DIRECTION }}</td>
						<td>{{ h.UF_CREATED_AT }}</td>
					</tr>
				</tbody>
			</table>
		</div>
	`,
};
