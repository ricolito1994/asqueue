import { AbstractApiService } from "../../services/AbstractApiService"
import { ONE_QUEUE_MANAGER } from "@/app/constants/api"

export class StudentService extends AbstractApiService
{
    protected queueManager;

    constructor(
        accessToken: string|undefined|null, 
        baseURL? : string|undefined|null, 
        refreshToken? : string|undefined|null,
        onAuthTokenUpdate? : (data:any) => void
    ){
        super(
            accessToken,
            baseURL,
            refreshToken,
            onAuthTokenUpdate
        )

        this.queueManager = ONE_QUEUE_MANAGER;
    }

    async create <T=any> (data: any, config?: any) {
        try {
            let response = await this.requestV2<T>(this.queueManager.student.create(), data, config);
            return response?.data
        } catch (e: any) {
            throw e;
        }
    }

    async findStudent <T=any> (data: any, config: any) {
         try {
            let response = await this.requestV2<T>(this.queueManager.student["find-student"](), data, config);
            return response?.data
        } catch (e: any) {
            throw e;
        }
    }

    async findStudentByEnrollmentNumber <T=any> (data: any, config: any) {
         try {
            let response = await this.requestV2<T>(this.queueManager.student["find-student-by-enrollment-number"](), data, config);
            return response?.data
        } catch (e: any) {
            throw e;
        }
    }

    async continueEnrollment <T=any> (studentId:number, stepId:number, data: any, config: any) {
         try {
            let response = await this.requestV2<T>(this.queueManager.student["continue-enrollment"](studentId, stepId), data, config);
            return response?.data
        } catch (e: any) {
            throw e;
        }
    }
}