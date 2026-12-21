import http from "@/core/api/defaultAxiosConfig";
import type {
  IMoodleCategory,
  IMoodleConnection,
  IMoodleCourse,
  IMoodleCoursePlan,
  IMoodleGradeEvaluation,
  IMoodleInstance,
  IMoodleOperation,
} from "@/modules/moodle/types/IMoodle";

interface IDataResponse<T> {
  data: T;
}

export const fetchMoodleInstances = async (): Promise<IMoodleInstance[]> => {
  const response = await http.get<IDataResponse<IMoodleInstance[]>>("/api/moodle/instances");
  return response.data.data;
};

export const fetchMoodleConnections = async (): Promise<IMoodleConnection[]> => {
  const response = await http.get<IDataResponse<IMoodleConnection[]>>("/api/moodle/connections");
  return response.data.data;
};

export const addMoodleConnection = async (params: { instance_key: string; token: string }) => {
  const response = await http.post<IDataResponse<IMoodleConnection>>("/api/moodle/connections", params);
  return response.data;
};

export const deleteMoodleConnection = async (instanceKey: string): Promise<void> => {
  await http.delete(`/api/moodle/connections/${encodeURIComponent(instanceKey)}`);
};

export const fetchMoodleCourses = async (instanceKey: string): Promise<IMoodleCourse[]> => {
  const response = await http.get<IDataResponse<IMoodleCourse[]>>("/api/moodle/courses", {
    params: { instance_key: instanceKey },
  });
  return response.data.data;
};

export const fetchMoodleCategories = async (instanceKey: string): Promise<IMoodleCategory[]> => {
  const response = await http.get<IDataResponse<IMoodleCategory[]>>("/api/moodle/categories", {
    params: { instance_key: instanceKey },
  });
  return response.data.data;
};

export const createMoodleCourseOperation = async (params: IMoodleCoursePlan) => {
  const response = await http.post<IDataResponse<IMoodleOperation>>("/api/moodle/course-operations", params);
  return response.data;
};

export const approveMoodleCourseOperation = async (operationId: number) => {
  const response = await http.post<IDataResponse<IMoodleOperation>>(
    `/api/moodle/course-operations/${operationId}/approve`,
  );
  return response.data;
};

export const fetchMoodleCourseOperations = async (): Promise<IMoodleOperation[]> => {
  const response = await http.get<IDataResponse<IMoodleOperation[]>>("/api/moodle/course-operations");
  return response.data.data;
};

export const rejectMoodleCourseOperation = async (operationId: number) => {
  const response = await http.post<IDataResponse<IMoodleOperation>>(
    `/api/moodle/course-operations/${operationId}/reject`,
  );
  return response.data;
};

export const fetchMoodleGradeEvaluations = async (status?: string): Promise<IMoodleGradeEvaluation[]> => {
  const response = await http.get<IDataResponse<IMoodleGradeEvaluation[]>>("/api/moodle/grade-evaluations", {
    params: status ? { status } : undefined,
  });
  return response.data.data;
};

export const reviewMoodleGradeEvaluation = async (
  evaluationId: number,
  params: { grade_final?: number; feedback?: string },
) => {
  const response = await http.patch<IDataResponse<IMoodleGradeEvaluation>>(
    `/api/moodle/grade-evaluations/${evaluationId}/review`,
    params,
  );
  return response.data;
};

export const approveMoodleGradeEvaluation = async (evaluationId: number) => {
  const response = await http.post<IDataResponse<IMoodleGradeEvaluation>>(
    `/api/moodle/grade-evaluations/${evaluationId}/approve`,
  );
  return response.data;
};

export const rejectMoodleGradeEvaluation = async (evaluationId: number) => {
  const response = await http.post<IDataResponse<IMoodleGradeEvaluation>>(
    `/api/moodle/grade-evaluations/${evaluationId}/reject`,
  );
  return response.data;
};
