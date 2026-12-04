import { describe, expect, it } from "vitest";

import { APP_NAME } from "./app-config";

describe("app-config", () => {
  it("exposes a non-empty application name", () => {
    expect(APP_NAME).toBeTypeOf("string");
    expect(APP_NAME.length).toBeGreaterThan(0);
  });
});
