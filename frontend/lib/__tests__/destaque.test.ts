import { describe, expect, it } from "vitest";
import { dividirDestaque, dividirDestaqueCpf } from "../destaque";

describe("dividirDestaque", () => {
  it("devolve o texto inteiro quando não há termo", () => {
    expect(dividirDestaque("Ana Souza", undefined)).toEqual([{ texto: "Ana Souza", destacado: false }]);
    expect(dividirDestaque("Ana Souza", "   ")).toEqual([{ texto: "Ana Souza", destacado: false }]);
  });

  it("marca o trecho sem diferenciar maiúsculas", () => {
    expect(dividirDestaque("Ana Souza", "ana")).toEqual([
      { texto: "Ana", destacado: true },
      { texto: " Souza", destacado: false },
    ]);
  });

  it("marca todas as ocorrências", () => {
    expect(dividirDestaque("ana e Ana", "ANA")).toEqual([
      { texto: "ana", destacado: true },
      { texto: " e ", destacado: false },
      { texto: "Ana", destacado: true },
    ]);
  });

  it("ignora espaços em volta do termo, como a API", () => {
    expect(dividirDestaque("Ana Souza", "  souza ")).toEqual([
      { texto: "Ana ", destacado: false },
      { texto: "Souza", destacado: true },
    ]);
  });

  it("trata o termo como texto, sem interpretar caracteres de expressão regular", () => {
    expect(dividirDestaque("PED.1*(A)", ".1*(a")).toEqual([
      { texto: "PED", destacado: false },
      { texto: ".1*(A", destacado: true },
      { texto: ")", destacado: false },
    ]);
    expect(dividirDestaque("100%", "%")).toEqual([
      { texto: "100", destacado: false },
      { texto: "%", destacado: true },
    ]);
  });

  it("não marca nada quando o termo não aparece", () => {
    expect(dividirDestaque("Ana Souza", "maria")).toEqual([{ texto: "Ana Souza", destacado: false }]);
  });

  it("acentos entram como caractere comum", () => {
    expect(dividirDestaque("João", "joão")).toEqual([{ texto: "João", destacado: true }]);
    expect(dividirDestaque("João", "jo")).toEqual([
      { texto: "Jo", destacado: true },
      { texto: "ão", destacado: false },
    ]);
  });
});

describe("dividirDestaqueCpf", () => {
  it("casa só com os dígitos digitados e marca no CPF formatado", () => {
    expect(dividirDestaqueCpf("529.982.247-25", "52998224725")).toEqual([
      { texto: "529.982.247-25", destacado: true },
    ]);
    expect(dividirDestaqueCpf("529.982.247-25", "529.982")).toEqual([
      { texto: "529.982", destacado: true },
      { texto: ".247-25", destacado: false },
    ]);
  });

  it("marca trecho que atravessa a pontuação", () => {
    expect(dividirDestaqueCpf("529.982.247-25", "9982")).toEqual([
      { texto: "52", destacado: false },
      { texto: "9.982", destacado: true },
      { texto: ".247-25", destacado: false },
    ]);
  });

  it("sem dígitos no termo não marca nada", () => {
    expect(dividirDestaqueCpf("529.982.247-25", "...")).toEqual([{ texto: "529.982.247-25", destacado: false }]);
    expect(dividirDestaqueCpf("529.982.247-25", "")).toEqual([{ texto: "529.982.247-25", destacado: false }]);
  });

  it("não marca quando a sequência de dígitos não existe no CPF", () => {
    expect(dividirDestaqueCpf("529.982.247-25", "1234")).toEqual([{ texto: "529.982.247-25", destacado: false }]);
  });
});
