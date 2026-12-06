import React, { useEffect, useMemo, useState, useRef } from "react";
import { Check, Info, ArrowLeftToLine, ArrowRight, Loader2, CircleCheck, GraduationCap } from "lucide-react";
import { notification } from 'antd';
import { StudentService } from "@/app/services/OneQueue/StudentService";

export type EnrollmentStep = {
    id: number;
    step: number;
    description: string;
    long_description: string | null;
    department_id: number;
};

type Props = {
    studentId: any,
    steps: EnrollmentStep[];
    activeStep: EnrollmentStep | null;
    onBack?: () => void;
    // onContinue?: () => void;
    isCheckEnrollmentProgress: boolean,
    /** true when the student has finished every step (student.is_done_enrollment) */
    isDoneEnrollment?: boolean;
    continueLabel?: string;
};

type StepStatus = "done" | "active" | "upcoming";

// "Step 1: Guidance Office" -> "Guidance Office"
const shortLabel = (description: string) => description.replace(/^Step\s*\d+\s*:\s*/i, "");

const cx = (...classes: (string | false | null | undefined)[]) => classes.filter(Boolean).join(" ");

const EnrollmentSteps: React.FC<Props> = ({
    studentId,
    steps,
    activeStep,
    onBack,
    isCheckEnrollmentProgress,
    isDoneEnrollment = false,
    continueLabel = "Continue",
}) => {
    const studentService = useRef(new StudentService(null))
    const [api, contextHolder] = notification.useNotification();
    const sortedSteps = useMemo(() => [...steps].sort((a, b) => a.step - b.step), [steps]);

    const isComplete = Boolean(isDoneEnrollment) && sortedSteps.length > 0;
    // when complete, every step counts as "done"
    const activeNumber = isComplete ? Number.POSITIVE_INFINITY : (activeStep?.step ?? 0);
    const lastStep = sortedSteps[sortedSteps.length - 1] ?? null;

    // which step's details are shown (defaults to the active step, or the last step when complete)
    const defaultSelectedId = isComplete ? lastStep?.id ?? null : activeStep?.id ?? null;
    const [selectedId, setSelectedId] = useState<number | null>(defaultSelectedId);
    const [isLoading, setIsLoading] = useState(false)
    const [successMessage, setSuccessMessage] = useState<string | null>(null)

    // follow the active step when it changes (e.g. after refetch)
    useEffect(() => {
        setSelectedId(defaultSelectedId);
    }, [defaultSelectedId]);

    const selected =
        sortedSteps.find((s) => s.id === selectedId) ?? activeStep ?? sortedSteps[0] ?? null;

    const getStatus = (step: EnrollmentStep): StepStatus => {
        if (step.step < activeNumber) return "done";
        if (step.step === activeNumber) return "active";
        return "upcoming";
    };

    const selectedStatus = selected ? getStatus(selected) : null;

    const continueEnrollment = async () => {
        try {
            setIsLoading(true)
            let res = await studentService.current.continueEnrollment(studentId, activeStep?.id ?? 0, null, null)
            setSuccessMessage(res?.message)
        } catch (e: any) {
            console.log(e)
            const data = e.response?.data;
            if (data?.message) {
                api.error({
                    message: "Submission failed",
                    description: e.response?.data.message,
                });
                return;
            }
        } finally {
            setIsLoading(false)
        }
    }

    return (
        <div className="w-full max-w-5xl mx-auto bg-white border-2 border-[#D1D9F0] rounded-2xl p-6">
            {contextHolder}
            <h2 className="text-2xl font-bold text-gray-800 mb-6 text-center">Enrollment Progress</h2>

            {/* ENROLLMENT COMPLETE BANNER */}
            {isComplete && !successMessage && (
                <div className="mb-6 rounded-xl border-2 border-green-500 bg-green-50 p-5 flex items-center gap-4">
                    <div className="w-14 h-14 shrink-0 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                        <GraduationCap className="w-8 h-8" />
                    </div>
                    <div className="text-left">
                        <h3 className="text-xl font-bold text-green-700">Enrollment Complete</h3>
                        <p className="text-gray-700">
                            You have completed all {sortedSteps.length} enrollment steps. No further action is needed.
                        </p>
                    </div>
                </div>
            )}

            {/* STEPPER */}
            <div className="overflow-x-auto pb-2">
                <div className="flex items-start min-w-[720px]">
                    {sortedSteps.map((step, index) => {
                        const status = getStatus(step);
                        const isSelected = selected?.id === step.id;
                        const isLast = index === sortedSteps.length - 1;

                        return (
                            <React.Fragment key={step.id}>
                                <button
                                    type="button"
                                    onClick={() => setSelectedId(step.id)}
                                    className="flex flex-col items-center w-24 shrink-0 group focus:outline-none"
                                >
                                    <div
                                        className={cx(
                                            "w-12 h-12 rounded-full flex items-center justify-center font-bold text-lg border-2 transition",
                                            status === "done" && !isComplete && "bg-blue-600 border-blue-600 text-white",
                                            status === "done" && isComplete && "bg-green-600 border-green-600 text-white",
                                            status === "active" &&
                                                "bg-white border-blue-600 text-blue-600 ring-4 ring-blue-200 animate-pulse",
                                            status === "upcoming" &&
                                                "bg-gray-100 border-gray-300 text-gray-400 group-hover:border-blue-300",
                                            isSelected && status !== "active" && "ring-4 ring-gray-200"
                                        )}
                                    >
                                        {status === "done" ? <Check className="w-6 h-6" /> : step.step}
                                    </div>

                                    <span
                                        className={cx(
                                            "mt-2 text-xs text-center leading-tight",
                                            status === "active" && "text-blue-600 font-semibold",
                                            status === "done" && "text-gray-700",
                                            status === "upcoming" && "text-gray-400"
                                        )}
                                    >
                                        {shortLabel(step.description)}
                                    </span>
                                </button>

                                {/* CONNECTOR LINE */}
                                {!isLast && (
                                    <div
                                        className={cx(
                                            "flex-1 h-1 mt-[22px] rounded-full transition",
                                            step.step < activeNumber
                                                ? (isComplete ? "bg-green-600" : "bg-blue-600")
                                                : "bg-gray-200"
                                        )}
                                    />
                                )}
                            </React.Fragment>
                        );
                    })}
                </div>
            </div>

            {/* DETAILS */}
            {(!successMessage && selected) && (
                <div
                    className={cx(
                        "mt-6 rounded-xl border-2 p-5 text-left",
                        selectedStatus === "active" ? "border-blue-500 bg-blue-50" : "border-[#D1D9F0] bg-gray-50"
                    )}
                >
                    <div className="flex items-center gap-2 mb-3">
                        <h3 className="text-lg font-semibold text-gray-800">{selected.description}</h3>

                        {selectedStatus === "active" && (
                            <span className="text-xs font-semibold bg-blue-600 text-white px-2 py-0.5 rounded-full">
                                Current
                            </span>
                        )}
                        {selectedStatus === "done" && (
                            <span className="text-xs font-semibold bg-green-600 text-white px-2 py-0.5 rounded-full">
                                Completed
                            </span>
                        )}
                    </div>

                    {selected.long_description ? (
                        <div
                            className="text-gray-700
                                       [&_div:first-child]:font-medium [&_div:first-child]:mb-1
                                       [&_ul]:list-disc [&_ul]:pl-6 [&_li]:mb-1"
                            dangerouslySetInnerHTML={{ __html: selected.long_description }}
                        />
                    ) : (
                        <p className="flex items-center gap-2 text-gray-500 italic">
                            <Info className="w-4 h-4" />
                            No additional requirements for this step.
                        </p>
                    )}
                </div>
            )}
            {successMessage && (
                <div className="mt-6 rounded-xl border-2 border-green-500 bg-green-50 p-6 text-center">
                    <div className="w-16 h-16 mx-auto mb-3 rounded-full bg-green-100 text-green-600 flex items-center justify-center">
                        <CircleCheck className="w-9 h-9" />
                    </div>
                    <h3 className="text-2xl font-bold text-green-700 mb-1">Success!</h3>
                    <p className="text-gray-700">{successMessage}</p>

                    {onBack && (
                        <div className="max-w-xs mx-auto mt-6">
                            <button
                                type="button"
                                onClick={() => {
                                    onBack();
                                    setSuccessMessage(null)
                                }}
                                className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                        hover:border-green-500 hover:bg-green-50 transition
                                        focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500"
                            >
                                <div className="w-9 h-9 shrink-0 bg-green-100 text-green-600 rounded-lg flex items-center justify-center">
                                    <Check className="w-5 h-5" />
                                </div>
                                <span className="text-base font-semibold text-gray-800">Done</span>
                            </button>
                        </div>
                    )}
                </div>
            )}
            {/* BUTTONS */}
            {!successMessage && (
                <div className="max-w-xs mx-auto flex flex-col gap-2 mt-6">
                    {isCheckEnrollmentProgress && !isComplete && (
                        <button
                            type="button"
                            onClick={() => continueEnrollment()}
                            disabled={isLoading}
                            className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                       hover:border-blue-500 hover:bg-blue-50 transition
                                       disabled:opacity-60 disabled:cursor-not-allowed
                                       focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                        >
                            <div className="w-9 h-9 shrink-0 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                                {isLoading ? (
                                    <Loader2 className="w-5 h-5 animate-spin" />
                                ) : (
                                    <ArrowRight className="w-5 h-5" />
                                )}
                            </div>
                            <span className="text-base font-semibold text-gray-800">
                                {isLoading ? "Please wait..." : continueLabel}
                            </span>
                        </button>
                    )}

                    {onBack && (
                        <button
                            type="button"
                            onClick={onBack}
                            disabled={isLoading}
                            className="w-full flex items-center gap-3 bg-white border-2 border-[#D1D9F0] rounded-xl px-4 py-3 text-left
                                       hover:border-blue-500 hover:bg-blue-50 transition
                                       disabled:opacity-60 disabled:cursor-not-allowed
                                       focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                        >
                            <div className="w-9 h-9 shrink-0 bg-blue-100 text-blue-600 rounded-lg flex items-center justify-center">
                                <ArrowLeftToLine className="w-5 h-5" />
                            </div>
                            <span className="text-base font-semibold text-gray-800">Back</span>
                        </button>
                    )}
                </div>
            )}
        </div>
    );
};

export default EnrollmentSteps;