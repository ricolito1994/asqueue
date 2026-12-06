import { useId } from "react";
import ConditionalRenderingLayout from "@layouts/ConditionalRenderingLayout";

type ASToggleButtonDisplayDirectionType = "left" | "right";

interface ASToggleButtonProps <T = ASToggleButtonDisplayDirectionType> {
  labelOn?: string;
  labelOff?: string;
  onValue: boolean;
  display: T;
  setOnValue: (value: boolean) => void;
}

export default function ASToggleButton({
  labelOn = "",
  labelOff = "",
  display,
  onValue,
  setOnValue,
}: ASToggleButtonProps) {
  const id = useId();

  return (
    <label htmlFor={id} className="inline-flex items-center gap-3 cursor-pointer select-none">
      <ConditionalRenderingLayout condition={display === "left"} elseRender={``}>
        <span className="text-sm font-medium text-gray-700">{onValue ? labelOn : labelOff}</span>
      </ConditionalRenderingLayout>
      <button
        id={id}
        type="button"
        role="switch"
        aria-checked={onValue}
        onClick={() => setOnValue(!onValue)}
        className={`relative inline-flex h-7 w-16 items-center rounded-full transition-colors
          focus:outline-none focus-visible:ring-4 focus-visible:ring-blue-300
          ${onValue ? "bg-blue-600" : "bg-gray-300"}`}
      >
        <span
          className={`inline-block h-6 w-6 rounded-full bg-white shadow transition-transform
            ${onValue ? "translate-x-9" : "translate-x-0.5"}`}
        />
      </button>
      <ConditionalRenderingLayout condition={display === "right"} elseRender={``}>
        <span className="text-sm font-medium text-gray-700">{onValue ? labelOn : labelOff}</span>
      </ConditionalRenderingLayout>
    </label>
  );
}